-- Las tablas. Las reglas que mueven el stock están en reglas.sql.

CREATE TABLE sucursal (
  id        int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  zona      text NOT NULL UNIQUE,
  direccion text NOT NULL DEFAULT '',
  telefono  text NOT NULL DEFAULT '',
  activa    boolean NOT NULL DEFAULT true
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

-- Entradas fallidas por nombre de usuario, exista o no la cuenta.
CREATE TABLE intento (
  usuario text PRIMARY KEY,
  fallos  int NOT NULL,
  ultimo  timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE proveedor (
  id           int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  nombre       text NOT NULL UNIQUE,
  contacto     text NOT NULL DEFAULT '',
  telefono     text NOT NULL DEFAULT '',
  correo       text NOT NULL DEFAULT '',
  dias_entrega int  NOT NULL DEFAULT 2 CHECK (dias_entrega BETWEEN 0 AND 90),
  activo       boolean NOT NULL DEFAULT true
);

CREATE TABLE producto (
  id            int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  codigo        text UNIQUE, -- El del código de barras, si tiene.
  nombre        text NOT NULL UNIQUE,
  categoria     text NOT NULL,
  precio_compra numeric(10, 2) NOT NULL CHECK (precio_compra >= 0),
  precio_venta  numeric(10, 2) NOT NULL CHECK (precio_venta > 0),
  proveedor_id  int NOT NULL REFERENCES proveedor,
  activo        boolean NOT NULL DEFAULT true,
  dibujo        text NOT NULL DEFAULT 'caja' -- El archivo de publico/dibujos, sin la extensión.
);

CREATE TABLE inventario (
  sucursal_id int NOT NULL REFERENCES sucursal,
  producto_id int NOT NULL REFERENCES producto,
  cantidad    int NOT NULL DEFAULT 0 CONSTRAINT stock_suficiente CHECK (cantidad >= 0),
  minimo      int NOT NULL DEFAULT 0 CHECK (minimo >= 0),
  PRIMARY KEY (sucursal_id, producto_id)
);

-- Kardex: cada cambio de stock, con su saldo. No se corrige ni se borra; un error se arregla con otro movimiento.
CREATE TABLE movimiento (
  id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  fecha          timestamptz NOT NULL,
  sucursal_id    int NOT NULL REFERENCES sucursal,
  producto_id    int NOT NULL REFERENCES producto,
  tipo           text NOT NULL CHECK (tipo IN ('inicial', 'venta', 'anulación', 'devolución', 'compra', 'envío', 'envío cancelado', 'llegada', 'ajuste')),
  cantidad       int NOT NULL CHECK (cantidad <> 0),
  saldo          int NOT NULL CHECK (saldo >= 0),
  funcionario_id int NOT NULL REFERENCES funcionario,
  documento      int, -- Número de la venta, el pedido o el traslado, según el tipo.
  motivo         text NOT NULL DEFAULT ''
);
CREATE INDEX movimiento_de_producto ON movimiento (sucursal_id, producto_id, id DESC);

CREATE TABLE cliente (
  ci       text PRIMARY KEY,
  nombre   text NOT NULL,
  telefono text NOT NULL DEFAULT '',
  correo   text NOT NULL DEFAULT '',
  creado   timestamptz NOT NULL DEFAULT now()
);

-- Un turno va desde que alguien abre su caja hasta que cuenta el efectivo y la cierra.
CREATE TABLE turno (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  sucursal_id    int NOT NULL REFERENCES sucursal,
  funcionario_id int NOT NULL REFERENCES funcionario,
  abierto        timestamptz NOT NULL DEFAULT now(),
  fondo          numeric(10, 2) NOT NULL CHECK (fondo >= 0),
  cerrado        timestamptz,
  esperado       numeric(10, 2),
  contado        numeric(10, 2) CHECK (contado >= 0),
  nota           text NOT NULL DEFAULT '',
  CHECK (num_nulls(cerrado, esperado, contado) IN (0, 3))
);
CREATE UNIQUE INDEX un_turno_abierto ON turno (funcionario_id) WHERE cerrado IS NULL;

-- Efectivo que entra (positivo) o sale (negativo) de la caja sin ser una venta.
CREATE TABLE turno_efectivo (
  id       int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  turno_id int NOT NULL REFERENCES turno,
  fecha    timestamptz NOT NULL DEFAULT now(),
  monto    numeric(10, 2) NOT NULL CHECK (monto <> 0),
  motivo   text NOT NULL
);
CREATE INDEX ON turno_efectivo (turno_id);

CREATE TABLE venta (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  fecha          timestamptz NOT NULL DEFAULT now(),
  sucursal_id    int NOT NULL REFERENCES sucursal,
  funcionario_id int NOT NULL REFERENCES funcionario,
  turno_id       int NOT NULL REFERENCES turno,
  cliente_ci     text REFERENCES cliente,
  pago           text NOT NULL CHECK (pago IN ('efectivo', 'tarjeta', 'qr')),
  total          numeric(10, 2) NOT NULL,
  recibido       numeric(10, 2) NOT NULL,
  anulada        boolean NOT NULL DEFAULT false,
  anulada_por    int REFERENCES funcionario,
  anulada_motivo text,
  anulada_fecha  timestamptz,
  CHECK (recibido >= total),
  CHECK (num_nulls(anulada_por, anulada_motivo, anulada_fecha) = CASE WHEN anulada THEN 0 ELSE 3 END)
);
CREATE INDEX venta_por_dia ON venta (sucursal_id, fecha);
CREATE INDEX ON venta (turno_id);
CREATE INDEX ON venta (cliente_ci) WHERE cliente_ci IS NOT NULL;

CREATE TABLE venta_producto (
  venta_id    int NOT NULL REFERENCES venta,
  producto_id int NOT NULL REFERENCES producto,
  cantidad    int NOT NULL CHECK (cantidad > 0),
  precio      numeric(10, 2) NOT NULL,
  costo       numeric(10, 2) NOT NULL, -- El de ese día, para saber cuánto se ganó aunque después cambie.
  PRIMARY KEY (venta_id, producto_id)
);
CREATE INDEX ON venta_producto (producto_id);

CREATE TABLE devolucion (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  fecha          timestamptz NOT NULL DEFAULT now(),
  venta_id       int NOT NULL REFERENCES venta,
  turno_id       int NOT NULL REFERENCES turno,
  funcionario_id int NOT NULL REFERENCES funcionario,
  motivo         text NOT NULL,
  total          numeric(10, 2) NOT NULL
);
CREATE INDEX ON devolucion (venta_id);
CREATE INDEX ON devolucion (turno_id);

CREATE TABLE devolucion_producto (
  devolucion_id int NOT NULL REFERENCES devolucion,
  producto_id   int NOT NULL REFERENCES producto,
  cantidad      int NOT NULL CHECK (cantidad > 0),
  vuelve        boolean NOT NULL, -- Si está en buen estado y regresa al estante.
  PRIMARY KEY (devolucion_id, producto_id)
);

CREATE TABLE pedido (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  creado         timestamptz NOT NULL DEFAULT now(),
  entrega        date NOT NULL,
  estado         text NOT NULL DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'parcial', 'recibido', 'cancelado')),
  sucursal_id    int NOT NULL REFERENCES sucursal,
  funcionario_id int NOT NULL REFERENCES funcionario,
  proveedor_id   int NOT NULL REFERENCES proveedor,
  nota           text NOT NULL DEFAULT ''
);
CREATE INDEX ON pedido (sucursal_id, estado);

CREATE TABLE pedido_producto (
  pedido_id   int NOT NULL REFERENCES pedido,
  producto_id int NOT NULL REFERENCES producto,
  cantidad    int NOT NULL CHECK (cantidad > 0),
  costo       numeric(10, 2) NOT NULL CHECK (costo >= 0),
  PRIMARY KEY (pedido_id, producto_id)
);

-- Un pedido puede llegar en varias entregas.
CREATE TABLE recepcion (
  id             int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  pedido_id      int NOT NULL REFERENCES pedido,
  fecha          timestamptz NOT NULL DEFAULT now(),
  funcionario_id int NOT NULL REFERENCES funcionario
);
CREATE INDEX ON recepcion (pedido_id);

CREATE TABLE recepcion_producto (
  recepcion_id int NOT NULL REFERENCES recepcion,
  producto_id  int NOT NULL REFERENCES producto,
  cantidad     int NOT NULL CHECK (cantidad > 0),
  costo        numeric(10, 2) NOT NULL CHECK (costo >= 0),
  PRIMARY KEY (recepcion_id, producto_id)
);

CREATE TABLE traslado (
  id          int GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  origen_id   int NOT NULL REFERENCES sucursal,
  destino_id  int NOT NULL REFERENCES sucursal,
  estado      text NOT NULL DEFAULT 'en camino' CHECK (estado IN ('en camino', 'recibido', 'cancelado')),
  enviado     timestamptz NOT NULL DEFAULT now(),
  enviado_por int NOT NULL REFERENCES funcionario,
  cerrado     timestamptz,
  cerrado_por int REFERENCES funcionario,
  CHECK (origen_id <> destino_id),
  CHECK ((estado = 'en camino') = (cerrado IS NULL AND cerrado_por IS NULL))
);

CREATE TABLE traslado_producto (
  traslado_id int NOT NULL REFERENCES traslado,
  producto_id int NOT NULL REFERENCES producto,
  cantidad    int NOT NULL CHECK (cantidad > 0),
  PRIMARY KEY (traslado_id, producto_id)
);

-- Quién cambió precios, cuentas, sucursales o cajas.
CREATE TABLE bitacora (
  id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  fecha          timestamptz NOT NULL DEFAULT now(),
  funcionario_id int NOT NULL REFERENCES funcionario,
  tema           text NOT NULL,
  detalle        text NOT NULL
);
CREATE INDEX ON bitacora (fecha DESC);
