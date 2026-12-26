-- El stock lo mueve la base de datos, así ninguna pantalla puede olvidarse de hacerlo.
-- Todo cambio pasa por mover(), que además lo anota en el kardex.

CREATE FUNCTION mover(
  _sucursal int, _producto int, _cantidad int, _tipo text, _quien int,
  _documento int DEFAULT NULL, _motivo text DEFAULT '', _fecha timestamptz DEFAULT now()
) RETURNS void LANGUAGE plpgsql AS $$
DECLARE
  _saldo int;
BEGIN
  INSERT INTO inventario (sucursal_id, producto_id) VALUES (_sucursal, _producto) ON CONFLICT DO NOTHING;
  UPDATE inventario SET cantidad = cantidad + _cantidad
  WHERE sucursal_id = _sucursal AND producto_id = _producto
  RETURNING cantidad INTO _saldo;
  INSERT INTO movimiento (fecha, sucursal_id, producto_id, tipo, cantidad, saldo, funcionario_id, documento, motivo)
  VALUES (_fecha, _sucursal, _producto, _tipo, _cantidad, _saldo, _quien, _documento, coalesce(_motivo, ''));
END $$;

-- Deja el stock en lo que se contó y devuelve la diferencia.
CREATE FUNCTION contar(_sucursal int, _producto int, _hay int, _quien int, _motivo text) RETURNS int LANGUAGE plpgsql AS $$
DECLARE
  _antes int;
BEGIN
  INSERT INTO inventario (sucursal_id, producto_id) VALUES (_sucursal, _producto) ON CONFLICT DO NOTHING;
  SELECT cantidad INTO _antes FROM inventario WHERE sucursal_id = _sucursal AND producto_id = _producto FOR UPDATE;
  IF _hay <> _antes THEN
    PERFORM mover(_sucursal, _producto, _hay - _antes, 'ajuste', _quien, NULL, _motivo);
  END IF;
  RETURN _hay - _antes;
END $$;

CREATE FUNCTION al_vender() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  v venta;
BEGIN
  SELECT * INTO v FROM venta WHERE id = NEW.venta_id;
  PERFORM mover(v.sucursal_id, NEW.producto_id, -NEW.cantidad, 'venta', v.funcionario_id, v.id, '', v.fecha);
  RETURN NULL;
END $$;
CREATE TRIGGER al_vender AFTER INSERT ON venta_producto FOR EACH ROW EXECUTE FUNCTION al_vender();

CREATE FUNCTION al_anular() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  d venta_producto;
BEGIN
  FOR d IN SELECT * FROM venta_producto WHERE venta_id = NEW.id ORDER BY producto_id LOOP
    PERFORM mover(NEW.sucursal_id, d.producto_id, d.cantidad, 'anulación', NEW.anulada_por, NEW.id, NEW.anulada_motivo, NEW.anulada_fecha);
  END LOOP;
  RETURN NULL;
END $$;
CREATE TRIGGER al_anular AFTER UPDATE OF anulada ON venta
  FOR EACH ROW WHEN (NEW.anulada AND NOT OLD.anulada) EXECUTE FUNCTION al_anular();

CREATE FUNCTION al_devolver() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  r record;
BEGIN
  SELECT v.sucursal_id, d.venta_id, d.funcionario_id, d.motivo, d.fecha INTO r
  FROM devolucion d JOIN venta v ON v.id = d.venta_id WHERE d.id = NEW.devolucion_id;
  PERFORM mover(r.sucursal_id, NEW.producto_id, NEW.cantidad, 'devolución', r.funcionario_id, r.venta_id, r.motivo, r.fecha);
  RETURN NULL;
END $$;
CREATE TRIGGER al_devolver AFTER INSERT ON devolucion_producto
  FOR EACH ROW WHEN (NEW.vuelve) EXECUTE FUNCTION al_devolver();

CREATE FUNCTION al_recibir() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  r record;
BEGIN
  SELECT p.sucursal_id, x.pedido_id, x.funcionario_id, x.fecha INTO r
  FROM recepcion x JOIN pedido p ON p.id = x.pedido_id WHERE x.id = NEW.recepcion_id;
  PERFORM mover(r.sucursal_id, NEW.producto_id, NEW.cantidad, 'compra', r.funcionario_id, r.pedido_id, '', r.fecha);
  RETURN NULL;
END $$;
CREATE TRIGGER al_recibir AFTER INSERT ON recepcion_producto FOR EACH ROW EXECUTE FUNCTION al_recibir();

-- Un traslado sale del origen al enviarlo y entra al destino cuando allá confirman que llegó.
CREATE FUNCTION al_enviar() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  t traslado;
BEGIN
  SELECT * INTO t FROM traslado WHERE id = NEW.traslado_id;
  PERFORM mover(t.origen_id, NEW.producto_id, -NEW.cantidad, 'envío', t.enviado_por, t.id, '', t.enviado);
  RETURN NULL;
END $$;
CREATE TRIGGER al_enviar AFTER INSERT ON traslado_producto FOR EACH ROW EXECUTE FUNCTION al_enviar();

CREATE FUNCTION al_cerrar_traslado() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
  d traslado_producto;
BEGIN
  FOR d IN SELECT * FROM traslado_producto WHERE traslado_id = NEW.id ORDER BY producto_id LOOP
    IF NEW.estado = 'recibido' THEN
      PERFORM mover(NEW.destino_id, d.producto_id, d.cantidad, 'llegada', NEW.cerrado_por, NEW.id, '', NEW.cerrado);
    ELSE
      PERFORM mover(NEW.origen_id, d.producto_id, d.cantidad, 'envío cancelado', NEW.cerrado_por, NEW.id, '', NEW.cerrado);
    END IF;
  END LOOP;
  RETURN NULL;
END $$;
CREATE TRIGGER al_cerrar_traslado AFTER UPDATE OF estado ON traslado
  FOR EACH ROW WHEN (OLD.estado = 'en camino' AND NEW.estado <> 'en camino') EXECUTE FUNCTION al_cerrar_traslado();

CREATE FUNCTION no_se_toca() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION 'La tabla % solo acepta filas nuevas', TG_TABLE_NAME;
END $$;
CREATE TRIGGER fijo BEFORE UPDATE OR DELETE ON movimiento FOR EACH ROW EXECUTE FUNCTION no_se_toca();
CREATE TRIGGER fija BEFORE UPDATE OR DELETE ON bitacora FOR EACH ROW EXECUTE FUNCTION no_se_toca();

-- Lo que se vendió menos lo que se devolvió, producto por producto. De aquí salen todos los reportes.
CREATE VIEW venta_neta AS
SELECT v.fecha, v.sucursal_id, v.funcionario_id, v.cliente_ci, v.pago, v.id AS venta_id,
       d.producto_id, d.cantidad, d.cantidad * d.precio AS importe, d.cantidad * d.costo AS costo
FROM venta v JOIN venta_producto d ON d.venta_id = v.id
WHERE NOT v.anulada
UNION ALL
SELECT r.fecha, v.sucursal_id, v.funcionario_id, v.cliente_ci, v.pago, NULL,
       x.producto_id, -x.cantidad, -x.cantidad * d.precio, CASE WHEN x.vuelve THEN -x.cantidad * d.costo ELSE 0 END
FROM devolucion r
JOIN venta v ON v.id = r.venta_id
JOIN devolucion_producto x ON x.devolucion_id = r.id
JOIN venta_producto d ON d.venta_id = v.id AND d.producto_id = x.producto_id;

-- Cuánto efectivo debería haber en cada caja.
CREATE VIEW turno_cuenta AS
SELECT t.id AS turno_id, v.ventas, v.efectivo, v.tarjeta, v.qr, e.ingresos, e.retiros, d.devuelto,
       t.fondo + v.efectivo + e.ingresos - e.retiros - d.devuelto AS en_caja
FROM turno t
CROSS JOIN LATERAL (
  SELECT count(*) AS ventas,
         coalesce(sum(total) FILTER (WHERE pago = 'efectivo'), 0) AS efectivo,
         coalesce(sum(total) FILTER (WHERE pago = 'tarjeta'), 0) AS tarjeta,
         coalesce(sum(total) FILTER (WHERE pago = 'qr'), 0) AS qr
  FROM venta WHERE turno_id = t.id AND NOT anulada
) v
CROSS JOIN LATERAL (
  SELECT coalesce(sum(monto) FILTER (WHERE monto > 0), 0) AS ingresos,
         coalesce(-sum(monto) FILTER (WHERE monto < 0), 0) AS retiros
  FROM turno_efectivo WHERE turno_id = t.id
) e
CROSS JOIN LATERAL (
  SELECT coalesce(sum(r.total) FILTER (WHERE o.pago = 'efectivo'), 0) AS devuelto
  FROM devolucion r JOIN venta o ON o.id = r.venta_id WHERE r.turno_id = t.id
) d;

CREATE VIEW pedido_linea AS
SELECT d.pedido_id, d.producto_id, d.cantidad, d.costo, coalesce(r.llego, 0)::int AS llego,
       (d.cantidad - coalesce(r.llego, 0))::int AS falta
FROM pedido_producto d
LEFT JOIN (
  SELECT x.pedido_id, y.producto_id, sum(y.cantidad) AS llego
  FROM recepcion x JOIN recepcion_producto y ON y.recepcion_id = x.id
  GROUP BY 1, 2
) r USING (pedido_id, producto_id);

-- Unidades que ya se pidieron o vienen de otra sucursal.
CREATE VIEW en_camino AS
SELECT sucursal_id, producto_id, sum(cantidad)::int AS cantidad
FROM (
  SELECT p.sucursal_id, l.producto_id, l.falta AS cantidad
  FROM pedido p JOIN pedido_linea l ON l.pedido_id = p.id WHERE p.estado IN ('pendiente', 'parcial')
  UNION ALL
  SELECT t.destino_id, d.producto_id, d.cantidad
  FROM traslado t JOIN traslado_producto d ON d.traslado_id = t.id WHERE t.estado = 'en camino'
) x
GROUP BY 1, 2;
