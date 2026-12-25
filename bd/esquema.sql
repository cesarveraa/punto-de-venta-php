CREATE TABLE sucursal (
  id   int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  zona text NOT NULL UNIQUE
);

CREATE TABLE funcionario (
  id          int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  usuario     text NOT NULL UNIQUE,
  nombre      text NOT NULL,
  rol         text NOT NULL CHECK (rol IN ('administrador', 'cajero', 'operativo')),
  clave       text NOT NULL,
  sucursal_id int  NOT NULL REFERENCES sucursal,
  activo      boolean NOT NULL DEFAULT true
);

CREATE TABLE proveedor (
  id     int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre text NOT NULL UNIQUE
);

CREATE TABLE producto (
  id            int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre        text NOT NULL UNIQUE,
  categoria     text NOT NULL,
  precio_compra numeric(10, 2) NOT NULL CHECK (precio_compra >= 0),
  precio_venta  numeric(10, 2) NOT NULL CHECK (precio_venta > 0),
  proveedor_id  int NOT NULL REFERENCES proveedor,
  activo        boolean NOT NULL DEFAULT true
);

CREATE TABLE inventario (
  sucursal_id int NOT NULL REFERENCES sucursal,
  producto_id int NOT NULL REFERENCES producto,
  cantidad    int NOT NULL DEFAULT 0 CONSTRAINT stock_suficiente CHECK (cantidad >= 0),
  minimo      int NOT NULL DEFAULT 0 CHECK (minimo >= 0),
  PRIMARY KEY (sucursal_id, producto_id)
);

CREATE TABLE cliente (
  ci     text PRIMARY KEY,
  nombre text NOT NULL
);

CREATE TABLE venta (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  fecha          timestamptz NOT NULL DEFAULT now(),
  sucursal_id    int NOT NULL REFERENCES sucursal,
  funcionario_id int NOT NULL REFERENCES funcionario,
  cliente_ci     text REFERENCES cliente,
  pago           text NOT NULL CHECK (pago IN ('efectivo', 'tarjeta', 'qr')),
  total          numeric(10, 2) NOT NULL,
  recibido       numeric(10, 2) NOT NULL,
  anulada        boolean NOT NULL DEFAULT false,
  CHECK (recibido >= total)
);
CREATE INDEX venta_por_dia ON venta (sucursal_id, fecha);

CREATE TABLE venta_producto (
  venta_id    int NOT NULL REFERENCES venta,
  producto_id int NOT NULL REFERENCES producto,
  cantidad    int NOT NULL CHECK (cantidad > 0),
  precio      numeric(10, 2) NOT NULL,
  PRIMARY KEY (venta_id, producto_id)
);

CREATE TABLE pedido (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  creado         timestamptz NOT NULL DEFAULT now(),
  entrega        date NOT NULL,
  estado         text NOT NULL DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'entregado', 'cancelado')),
  sucursal_id    int NOT NULL REFERENCES sucursal,
  funcionario_id int NOT NULL REFERENCES funcionario,
  producto_id    int NOT NULL REFERENCES producto,
  cantidad       int NOT NULL CHECK (cantidad > 0)
);

-- El stock lo mueve la base de datos, así ninguna pantalla puede olvidarse de hacerlo.

CREATE FUNCTION descontar_venta() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  UPDATE inventario i SET cantidad = i.cantidad - NEW.cantidad
  FROM venta v
  WHERE v.id = NEW.venta_id AND i.sucursal_id = v.sucursal_id AND i.producto_id = NEW.producto_id;
  IF NOT FOUND THEN
    RAISE check_violation USING MESSAGE = 'El producto no está en el inventario', CONSTRAINT = 'stock_suficiente';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER al_vender AFTER INSERT ON venta_producto FOR EACH ROW EXECUTE FUNCTION descontar_venta();

CREATE FUNCTION devolver_venta() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  UPDATE inventario i SET cantidad = i.cantidad + d.cantidad
  FROM venta_producto d
  WHERE d.venta_id = NEW.id AND i.sucursal_id = NEW.sucursal_id AND i.producto_id = d.producto_id;
  RETURN NEW;
END $$;
CREATE TRIGGER al_anular AFTER UPDATE OF anulada ON venta
  FOR EACH ROW WHEN (NEW.anulada AND NOT OLD.anulada) EXECUTE FUNCTION devolver_venta();

CREATE FUNCTION recibir_pedido() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO inventario (sucursal_id, producto_id, cantidad)
  VALUES (NEW.sucursal_id, NEW.producto_id, NEW.cantidad)
  ON CONFLICT (sucursal_id, producto_id) DO UPDATE SET cantidad = inventario.cantidad + EXCLUDED.cantidad;
  RETURN NEW;
END $$;
CREATE TRIGGER al_entregar AFTER UPDATE OF estado ON pedido
  FOR EACH ROW WHEN (NEW.estado = 'entregado' AND OLD.estado = 'pendiente') EXECUTE FUNCTION recibir_pedido();
