-- Datos inventados: un mes de trabajo en dos sucursales, para probar el sistema.
-- No los uses en una tienda abierta, porque las claves son públicas.
CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO sucursal (zona, direccion, telefono) VALUES
  ('Centro', 'Calle del Ejemplo 100', '200 0001'),
  ('Miraflores', 'Avenida del Ejemplo 200', '200 0002');

INSERT INTO funcionario (usuario, nombre, rol, clave, sucursal_id) VALUES
  ('admin',    'Elena Rojas',  'administrador', crypt('admin1234',   gen_salt('bf', 10)), 1),
  ('caja',     'Marco Flores', 'cajero',        crypt('caja1234',    gen_salt('bf', 10)), 1),
  ('almacen',  'Rosa Quispe',  'operativo',     crypt('almacen1234', gen_salt('bf', 10)), 1),
  ('caja2',    'Pablo Vargas', 'cajero',        crypt('caja1234',    gen_salt('bf', 10)), 2),
  ('almacen2', 'Nora Choque',  'operativo',     crypt('almacen1234', gen_salt('bf', 10)), 2),
  ('tarde',    'Lidia Apaza',  'cajero',        crypt('caja1234',    gen_salt('bf', 10)), 1);

INSERT INTO proveedor (nombre, contacto, telefono, correo, dias_entrega) VALUES
  ('Lácteos del Valle',  'Irma Salas',     '700 00001', 'pedidos@lacteos.example',   1),
  ('Molino Altura',      'Hugo Condori',   '700 00002', 'ventas@molino.example',     2),
  ('Huerta Río Abajo',   'Delia Mamani',   '700 00003', '',                          1),
  ('Distribuidora Sur',  'Óscar Beltrán',  '700 00004', 'ventas@sur.example',        3),
  ('Limpieza Total',     'Carla Núñez',    '700 00005', 'pedidos@limpieza.example',  4);

INSERT INTO producto (nombre, categoria, precio_compra, precio_venta, proveedor_id, dibujo) VALUES
  ('Leche entera 1 L',       'Lácteos',    5.60,  7.00, 1, 'leche'),
  ('Yogur de durazno 1 L',   'Lácteos',   10.50, 14.00, 1, 'yogur'),
  ('Queso criollo 500 g',    'Lácteos',   18.00, 24.50, 1, 'queso'),
  ('Mantequilla 200 g',      'Lácteos',   11.20, 15.00, 1, 'mantequilla'),
  ('Marraqueta',             'Panadería',  0.45,  0.60, 2, 'baguette'),
  ('Pan molde integral',     'Panadería', 11.00, 15.50, 2, 'pan'),
  ('Cuñapé 6 unidades',      'Panadería', 12.00, 18.00, 2, 'rosca'),
  ('Empanada de queso',      'Panadería',  3.20,  5.00, 2, 'empanada'),
  ('Papa imilla 1 kg',       'Verduras',   5.00,  8.00, 3, 'papa'),
  ('Tomate 1 kg',            'Verduras',   6.50, 10.00, 3, 'tomate'),
  ('Cebolla 1 kg',           'Verduras',   4.80,  7.50, 3, 'cebolla'),
  ('Locoto 250 g',           'Verduras',   3.50,  6.00, 3, 'aji'),
  ('Zanahoria 1 kg',         'Verduras',   3.80,  6.00, 3, 'zanahoria'),
  ('Plátano 1 kg',           'Verduras',   4.00,  6.50, 3, 'platano'),
  ('Arroz 1 kg',             'Abarrotes',  7.00,  9.50, 4, 'arroz'),
  ('Fideo 400 g',            'Abarrotes',  4.20,  6.00, 4, 'fideo'),
  ('Aceite 900 ml',          'Abarrotes', 11.00, 14.50, 4, 'aceituna'),
  ('Azúcar 1 kg',            'Abarrotes',  5.20,  7.00, 4, 'sal'),
  ('Quinua real 500 g',      'Abarrotes', 10.00, 15.00, 2, 'espiga'),
  ('Avena 500 g',            'Abarrotes',  6.50,  9.00, 2, 'tazon'),
  ('Atún en lata 170 g',     'Abarrotes',  8.80, 12.50, 4, 'lata'),
  ('Café molido 250 g',      'Abarrotes', 22.00, 31.00, 4, 'cafe'),
  ('Mate de coca 25 u.',     'Abarrotes',  5.00,  8.00, 4, 'te'),
  ('Agua con gas 2 L',       'Bebidas',    5.00,  8.00, 4, 'burbujas'),
  ('Agua sin gas 600 ml',    'Bebidas',    2.60,  4.50, 4, 'gota'),
  ('Jugo de manzana 1 L',    'Bebidas',    8.00, 12.00, 4, 'jugo'),
  ('Refresco de quinua 1 L', 'Bebidas',    6.80, 10.00, 1, 'tropical'),
  ('Detergente 800 g',       'Limpieza',  14.00, 19.50, 5, 'balde'),
  ('Papel higiénico 4 u.',   'Limpieza',   9.00, 13.00, 5, 'papel'),
  ('Jabón de manos 220 ml',  'Limpieza',   8.50, 12.50, 5, 'jabon'),
  ('Lavandina 1 L',          'Limpieza',   5.50,  8.00, 5, 'botella'),
  ('Esponja 3 u.',           'Limpieza',   4.00,  6.50, 5, 'esponja');

-- Códigos de barras de uso interno (los que empiezan con 2), con su dígito de control.
UPDATE producto SET codigo = c || (10 - (SELECT sum(substr(c, i, 1)::int * CASE WHEN i % 2 = 0 THEN 3 ELSE 1 END) FROM generate_series(1, 12) i) % 10) % 10
FROM (SELECT id AS n, '2' || lpad(id::text, 11, '0') AS c FROM producto) x
WHERE x.n = producto.id AND categoria NOT IN ('Verduras', 'Panadería');

INSERT INTO cliente (ci, nombre, telefono, correo, creado) VALUES
  ('1000001', 'Ana Mamani',       '700 10001', 'ana@correo.example', now() - interval '80 days'),
  ('1000002', 'Luis Peredo',      '700 10002', '',                   now() - interval '71 days'),
  ('1000003', 'Teresa Callisaya', '',          '',                   now() - interval '64 days'),
  ('1000004', 'Jorge Salinas',    '700 10004', '',                   now() - interval '52 days'),
  ('1000005', 'Mónica Aguilar',   '700 10005', 'monica@correo.example', now() - interval '40 days'),
  ('1000006', 'Iván Tarqui',      '',          '',                   now() - interval '33 days'),
  ('1000007', 'Silvia Paredes',   '700 10007', '',                   now() - interval '21 days'),
  ('1000008', 'Raúl Gutiérrez',   '',          '',                   now() - interval '12 days'),
  ('1000009', 'Pensión La Olla',  '700 10009', 'olla@correo.example', now() - interval '90 days');

DO $$
DECLARE
  -- Del más vendido al menos vendido.
  populares int[] := ARRAY[5, 1, 9, 25, 10, 8, 15, 24, 11, 6, 14, 18, 16, 2, 17, 29, 13, 3, 26, 12, 21, 7, 20, 27, 28, 4, 31, 23, 22, 30, 19, 32];
  olvidados int[] := ARRAY[2, 7, 12, 22]; -- Nadie los repuso los últimos días en Centro.
  abre timestamptz; cierra timestamptz; momento timestamptz;
  t int; v int; o int; r int; n int; cual int; lleva int; hay int; quien int; suma numeric; caja numeric; pago text; ci text; x record; p record;
BEGIN
  PERFORM setseed(0.42);

  -- Stock con el que empezó el mes.
  INSERT INTO inventario (sucursal_id, producto_id, minimo)
  SELECT s.id, q, CASE WHEN q = 5 THEN 60 WHEN i <= 8 THEN 14 WHEN i <= 20 THEN 9 ELSE 5 END
  FROM sucursal s, unnest(populares) WITH ORDINALITY u (q, i);
  PERFORM mover(i.sucursal_id, i.producto_id, i.minimo * 5, 'inicial', CASE i.sucursal_id WHEN 1 THEN 3 ELSE 5 END, NULL, '', current_date - 31 + interval '18 hours')
  FROM inventario i ORDER BY i.sucursal_id, i.producto_id;

  FOR d IN REVERSE 30..1 LOOP
    -- Lunes y jueves llegan los pedidos hechos dos días antes.
    IF extract(isodow FROM current_date - d) IN (1, 4) THEN
      FOR x IN SELECT s.id AS sucursal, w.id AS proveedor FROM sucursal s, proveedor w ORDER BY 1, 2 LOOP
        IF EXISTS (SELECT 1 FROM inventario i JOIN producto q ON q.id = i.producto_id WHERE i.sucursal_id = x.sucursal AND q.proveedor_id = x.proveedor AND i.cantidad < i.minimo * 3
                   AND NOT (x.sucursal = 1 AND d < 10 AND q.id = ANY (olvidados))) THEN
          quien := CASE x.sucursal WHEN 1 THEN 3 ELSE 5 END;
          INSERT INTO pedido (creado, entrega, estado, sucursal_id, funcionario_id, proveedor_id)
          VALUES (current_date - d - 2 + interval '16 hours', current_date - d - CASE WHEN random() < 0.15 THEN 1 ELSE 0 END, 'recibido', x.sucursal, quien, x.proveedor) RETURNING id INTO o;
          INSERT INTO recepcion (pedido_id, fecha, funcionario_id) VALUES (o, current_date - d + interval '7 hours 40 minutes', quien) RETURNING id INTO r;
          FOR p IN SELECT i.producto_id, i.minimo * 5 - i.cantidad AS cantidad, q.precio_compra FROM inventario i JOIN producto q ON q.id = i.producto_id
                   WHERE i.sucursal_id = x.sucursal AND q.proveedor_id = x.proveedor AND i.cantidad < i.minimo * 3
                   AND NOT (x.sucursal = 1 AND d < 10 AND q.id = ANY (olvidados)) ORDER BY 1 LOOP
            INSERT INTO pedido_producto VALUES (o, p.producto_id, p.cantidad, p.precio_compra);
            INSERT INTO recepcion_producto VALUES (r, p.producto_id, p.cantidad, p.precio_compra);
          END LOOP;
        END IF;
      END LOOP;
    END IF;

    -- Lo que Centro mandó la noche anterior.
    IF d = 5 THEN
      UPDATE traslado SET estado = 'recibido', cerrado = current_date - d + interval '7 hours 50 minutes', cerrado_por = 5;
    END IF;

    -- Centro trabaja en dos turnos; Miraflores, en uno.
    FOR x IN SELECT * FROM (VALUES (1, 2, 8, 6, 9), (1, 6, 14, 7, 12), (2, 4, 9, 10, 10)) w (sucursal, cajero, desde, horas, ventas) LOOP
      abre := current_date - d + x.desde * interval '1 hour' + floor(random() * 9) * interval '1 minute';
      cierra := current_date - d + (x.desde + x.horas) * interval '1 hour' + floor(random() * 14) * interval '1 minute';
      INSERT INTO turno (sucursal_id, funcionario_id, abierto, fondo) VALUES (x.sucursal, x.cajero, abre, 200) RETURNING id INTO t;
      -- Los sábados se vende más y los domingos menos.
      n := x.ventas + floor(random() * 5)::int + CASE extract(isodow FROM current_date - d) WHEN 6 THEN 6 WHEN 7 THEN -4 ELSE 0 END;
      FOR i IN 1..n LOOP
        momento := abre + (cierra - abre) * power((i - random() * 0.9) / (n + 0.5), 0.8);
        pago := CASE WHEN random() < 0.55 THEN 'efectivo' WHEN random() < 0.78 THEN 'qr' ELSE 'tarjeta' END;
        ci := CASE WHEN random() < 0.32 THEN (1000001 + floor(9 * power(random(), 1.4)))::text END;
        INSERT INTO venta (fecha, sucursal_id, funcionario_id, turno_id, cliente_ci, pago, total, recibido) VALUES (momento, x.sucursal, x.cajero, t, ci, pago, 0, 0) RETURNING id INTO v;
        FOR k IN 1..1 + floor(random() * 5)::int LOOP
          cual := populares[1 + floor(32 * power(random(), 1.6))::int];
          CONTINUE WHEN EXISTS (SELECT 1 FROM venta_producto WHERE venta_id = v AND producto_id = cual);
          SELECT cantidad INTO hay FROM inventario WHERE sucursal_id = x.sucursal AND producto_id = cual;
          lleva := least(hay, CASE WHEN cual = 5 THEN 4 + floor(random() * 9)::int WHEN random() < 0.65 THEN 1 ELSE 2 + floor(random() * 2)::int END);
          CONTINUE WHEN lleva = 0;
          INSERT INTO venta_producto SELECT v, id, lleva, precio_venta, precio_compra FROM producto WHERE id = cual;
        END LOOP;
        IF NOT EXISTS (SELECT 1 FROM venta_producto WHERE venta_id = v) THEN
          INSERT INTO venta_producto SELECT v, q.id, 1, q.precio_venta, q.precio_compra
          FROM producto q JOIN inventario e ON e.producto_id = q.id WHERE e.sucursal_id = x.sucursal ORDER BY e.cantidad DESC, q.id LIMIT 1;
        END IF;
        SELECT sum(cantidad * precio) INTO suma FROM venta_producto WHERE venta_id = v;
        UPDATE venta SET total = suma, recibido = CASE WHEN venta.pago = 'efectivo' AND random() < 0.7 THEN ceil(suma / 10) * 10 ELSE suma END WHERE id = v;
        IF random() < 0.012 THEN
          UPDATE venta SET anulada = true, anulada_por = 1, anulada_fecha = momento + interval '4 minutes', anulada_motivo = CASE WHEN random() < 0.5 THEN 'Se registró dos veces' ELSE 'El cliente se arrepintió' END WHERE id = v;
        ELSIF random() < 0.02 THEN
          INSERT INTO devolucion (fecha, venta_id, turno_id, funcionario_id, motivo, total)
          SELECT momento + interval '12 minutes', v, t, x.cajero, CASE WHEN random() < 0.5 THEN 'Producto en mal estado' ELSE 'Se equivocó de producto' END, max(precio) FROM venta_producto WHERE venta_id = v RETURNING id INTO r;
          INSERT INTO devolucion_producto SELECT r, producto_id, 1, random() < 0.5 FROM venta_producto WHERE venta_id = v ORDER BY precio DESC, producto_id LIMIT 1;
        END IF;
      END LOOP;

      IF random() < 0.25 THEN
        INSERT INTO turno_efectivo (turno_id, fecha, monto, motivo) VALUES (t, abre + interval '95 minutes', -15, 'Compra de bolsas');
      END IF;
      SELECT en_caja INTO caja FROM turno_cuenta WHERE turno_id = t;
      IF caja > 400 THEN
        INSERT INTO turno_efectivo (turno_id, fecha, monto, motivo) VALUES (t, cierra - interval '20 minutes', -floor((caja - 200) / 100) * 100, 'Depósito al banco');
      END IF;
      UPDATE turno SET cerrado = cierra, esperado = c.en_caja,
        contado = c.en_caja + CASE WHEN random() < 0.8 THEN 0 ELSE (ARRAY[-2, -0.5, 1, -5, 0.5])[1 + floor(random() * 5)::int] END
      FROM turno_cuenta c WHERE turno.id = t AND c.turno_id = t;
    END LOOP;

    -- Al cerrar se anota lo que se arruinó.
    IF d % 6 = 0 THEN
      PERFORM mover(1, 14, -2, 'ajuste', 3, NULL, 'Vencido', current_date - d + interval '21 hours 20 minutes');
      PERFORM mover(2, 10, -1, 'ajuste', 5, NULL, 'Roto', current_date - d + interval '20 hours 10 minutes');
    END IF;
    IF d = 6 THEN
      INSERT INTO traslado (origen_id, destino_id, enviado, enviado_por) VALUES (1, 2, current_date - d + interval '21 hours 25 minutes', 3);
      INSERT INTO traslado_producto VALUES (1, 28, 4), (1, 29, 6);
    END IF;
  END LOOP;
END $$;

-- Dos traslados que salieron anoche y siguen en camino.
INSERT INTO traslado (origen_id, destino_id, enviado, enviado_por) VALUES
  (2, 1, current_date - interval '3 hours 40 minutes', 5), (1, 2, current_date - interval '2 hours 40 minutes', 3);
INSERT INTO traslado_producto VALUES (2, 19, 3), (2, 22, 2), (3, 32, 4);

-- Lo que quedaba de los olvidados casi no alcanza.
SELECT mover(1, i.producto_id, -(i.cantidad - w.queda), 'ajuste', 3, NULL, w.motivo, current_date - interval '2 hours 30 minutes')
FROM (VALUES (2, 0, 'Vencido'), (12, 2, 'Vencido'), (22, 3, 'Conteo'), (7, 1, 'Roto')) w (producto, queda, motivo)
JOIN inventario i ON i.sucursal_id = 1 AND i.producto_id = w.producto WHERE i.cantidad > w.queda;

-- Pedidos abiertos: uno atrasado, uno que llegó en parte y uno para mañana.
INSERT INTO pedido (creado, entrega, estado, sucursal_id, funcionario_id, proveedor_id, nota)
SELECT current_date - dias + interval '16 hours', current_date + llega, estado, sucursal, quien, proveedor, nota FROM (VALUES
  (5, -1, 'pendiente', 1, 3, 5, 'Entregar por la puerta de atrás'), (3, 0, 'parcial', 1, 3, 4, ''), (1, 1, 'pendiente', 1, 3, 1, ''), (2, 1, 'pendiente', 2, 5, 2, '')
) w (dias, llega, estado, sucursal, quien, proveedor, nota);
INSERT INTO pedido_producto (pedido_id, producto_id, cantidad, costo)
SELECT max_id - 4 + n, producto, cantidad, precio_compra FROM (SELECT max(id) AS max_id FROM pedido) m,
  (VALUES (1, 28, 12), (1, 31, 20), (2, 15, 40), (2, 17, 24), (2, 22, 15), (3, 1, 60), (3, 2, 30), (4, 5, 200), (4, 7, 15)) w (n, producto, cantidad)
JOIN producto p ON p.id = w.producto;
INSERT INTO recepcion (pedido_id, fecha, funcionario_id) SELECT max(id) - 2, least(now(), current_date + interval '7 hours 40 minutes'), 3 FROM pedido;
INSERT INTO recepcion_producto SELECT r.id, w.producto, w.cantidad, p.precio_compra
FROM (SELECT max(id) AS id FROM recepcion) r, (VALUES (15, 40), (17, 10)) w (producto, cantidad) JOIN producto p ON p.id = w.producto;

INSERT INTO bitacora (fecha, funcionario_id, tema, detalle) VALUES
  (current_date - 24 + time '10:15', 1, 'Personal',    'Agregó a Lidia Apaza (tarde) en Caja'),
  (current_date - 19 + time '18:32', 1, 'Precios',     'Café molido 250 g: de 29,00 Bs a 31,00 Bs'),
  (current_date - 19 + time '18:30', 1, 'Costos',      'Café molido 250 g: de 20,50 Bs a 22,00 Bs'),
  (current_date - 11 + time '09:05', 1, 'Proveedores', 'Agregó Limpieza Total'),
  (current_date - 4 + time '11:48',  1, 'Precios',     'Aceite 900 ml: de 14,00 Bs a 14,50 Bs');
