-- Datos inventados para probar el sistema. No los uses en una tienda abierta: las claves son públicas.
CREATE EXTENSION IF NOT EXISTS pgcrypto;

INSERT INTO sucursal (zona) VALUES ('Centro'), ('Miraflores');

INSERT INTO funcionario (usuario, nombre, rol, clave, sucursal_id) VALUES
  ('admin',   'Elena Rojas',   'administrador', crypt('admin1234',   gen_salt('bf', 10)), 1),
  ('caja',    'Marco Flores',  'cajero',        crypt('caja1234',    gen_salt('bf', 10)), 1),
  ('almacen', 'Rosa Quispe',   'operativo',     crypt('almacen1234', gen_salt('bf', 10)), 1),
  ('caja2',   'Pablo Vargas',  'cajero',        crypt('caja1234',    gen_salt('bf', 10)), 2);

INSERT INTO proveedor (nombre) VALUES ('Lácteos del Valle'), ('Molino Altura'), ('Huerta Río Abajo'), ('Distribuidora Sur');

INSERT INTO producto (nombre, categoria, precio_compra, precio_venta, proveedor_id) VALUES
  ('Leche entera 1 L',      'Lácteos',   5.60,  7.00, 1),
  ('Yogur de durazno 1 L',  'Lácteos',  10.50, 14.00, 1),
  ('Queso criollo 500 g',   'Lácteos',  18.00, 24.50, 1),
  ('Mantequilla 200 g',     'Lácteos',  11.20, 15.00, 1),
  ('Marraqueta',            'Panadería', 0.45,  0.60, 2),
  ('Pan molde integral',    'Panadería',11.00, 15.50, 2),
  ('Cuñapé 6 unidades',     'Panadería',12.00, 18.00, 2),
  ('Papa imilla 1 kg',      'Verduras',  5.00,  8.00, 3),
  ('Tomate 1 kg',           'Verduras',  6.50, 10.00, 3),
  ('Cebolla 1 kg',          'Verduras',  4.80,  7.50, 3),
  ('Locoto 250 g',          'Verduras',  3.50,  6.00, 3),
  ('Arroz 1 kg',            'Abarrotes', 7.00,  9.50, 4),
  ('Fideo 400 g',           'Abarrotes', 4.20,  6.00, 4),
  ('Aceite 900 ml',         'Abarrotes',11.00, 14.50, 4),
  ('Quinua real 500 g',     'Abarrotes',10.00, 15.00, 2),
  ('Café molido 250 g',     'Abarrotes',22.00, 31.00, 4),
  ('Agua con gas 2 L',      'Bebidas',   5.00,  8.00, 4),
  ('Jugo de manzana 1 L',   'Bebidas',   8.00, 12.00, 4),
  ('Detergente 800 g',      'Limpieza', 14.00, 19.50, 4),
  ('Papel higiénico 4 u.',  'Limpieza',  9.00, 13.00, 4);

INSERT INTO inventario (sucursal_id, producto_id, cantidad, minimo)
SELECT s.id, p.id, 400 + (p.id * 37 + s.id * 11) % 90, 12 FROM sucursal s, producto p;

INSERT INTO cliente (ci, nombre) VALUES ('1000001', 'Ana Mamani'), ('1000002', 'Luis Peredo');

-- Dos semanas de ventas.
DO $$
DECLARE dia int; n int; k int; v int; p int; s int; t numeric;
BEGIN
  FOR dia IN REVERSE 13..1 LOOP
    FOR n IN 1..(6 + (dia * 5) % 7) LOOP
      s := CASE WHEN n % 4 = 0 THEN 2 ELSE 1 END;
      INSERT INTO venta (fecha, sucursal_id, funcionario_id, cliente_ci, pago, total, recibido)
      VALUES (date_trunc('day', now()) - dia * interval '1 day' + interval '8 hours' + n * interval '47 minutes',
              s, CASE s WHEN 1 THEN 2 ELSE 4 END, CASE WHEN n % 5 = 0 THEN '1000001' END,
              (ARRAY['efectivo', 'qr', 'tarjeta'])[1 + (n + dia) % 3], 0, 0)
      RETURNING id INTO v;
      FOR k IN 0..(n + dia) % 4 LOOP
        p := 1 + (n * 7 + dia * 3 + k * 6) % 20;
        INSERT INTO venta_producto SELECT v, id, 1 + (k + n) % 3, precio_venta FROM producto WHERE id = p;
      END LOOP;
      SELECT sum(cantidad * precio) INTO t FROM venta_producto WHERE venta_id = v;
      UPDATE venta SET total = t, recibido = t WHERE id = v;
    END LOOP;
  END LOOP;
END $$;

-- Un estante de tamaño normal, con algunos productos por acabarse.
UPDATE inventario SET cantidad = 18 + (producto_id * 13 + sucursal_id * 5) % 60;
UPDATE inventario SET cantidad = 4 WHERE producto_id IN (7, 16) AND sucursal_id = 1;
UPDATE inventario SET cantidad = 0 WHERE producto_id = 11 AND sucursal_id = 1;

INSERT INTO pedido (entrega, sucursal_id, funcionario_id, producto_id, cantidad) VALUES
  (current_date + 1, 1, 3, 11, 30), (current_date + 2, 1, 3, 16, 24);
