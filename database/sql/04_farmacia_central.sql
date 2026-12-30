-- Farmacia Central y traspasos entre farmacias (migración 2026_02_01_000004).
-- SIMA tenía dos inventarios (stock = hospitalaria con item, stock_ceye = quirófano con material_ceye).
-- Estas tablas agregan el almacén central que compra y surte a las dos, con el mismo estilo de SIMA.
CREATE TABLE IF NOT EXISTS stock_central (
  stock_id INT NOT NULL AUTO_INCREMENT,
  catalogo CHAR(1) NOT NULL COMMENT 'F = item (hospitalaria), C = material_ceye (quirófano)',
  item_id INT NOT NULL,
  stock_lote VARCHAR(60) NOT NULL DEFAULT '',
  stock_expiry DATE NULL,
  stock_qty INT NOT NULL DEFAULT 0,
  stock_entradas INT NOT NULL DEFAULT 0,
  stock_salidas INT NOT NULL DEFAULT 0,
  stock_devoluciones INT NOT NULL DEFAULT 0,
  stock_added DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  id_usua INT NOT NULL DEFAULT 0,
  PRIMARY KEY (stock_id), KEY idx_producto (catalogo, item_id), KEY idx_caducidad (stock_expiry)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS entradas_central (
  entrada_id INT NOT NULL AUTO_INCREMENT,
  catalogo CHAR(1) NOT NULL,
  item_id INT NOT NULL,
  entrada_qty INT NOT NULL,
  entrada_added DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  id_usua INT NOT NULL DEFAULT 0,
  item_cost DOUBLE(10,2) NOT NULL DEFAULT 0,
  entrada_lote VARCHAR(60) NOT NULL DEFAULT '',
  entrada_expiry DATE NULL,
  factura VARCHAR(60) NOT NULL DEFAULT '',
  fecha_factura DATE NULL,
  proveedor VARCHAR(150) NOT NULL DEFAULT '',
  motivo VARCHAR(100) NOT NULL DEFAULT 'COMPRA',
  PRIMARY KEY (entrada_id), KEY idx_producto (catalogo, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS salidas_central (
  id_salida INT NOT NULL AUTO_INCREMENT,
  catalogo CHAR(1) NOT NULL,
  item_id INT NOT NULL,
  stock_id INT NOT NULL,
  cantidad INT NOT NULL,
  tipo_salida VARCHAR(50) NOT NULL,
  referencia VARCHAR(255) NOT NULL DEFAULT '',
  fecha DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  id_usua INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_salida), KEY idx_producto (catalogo, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS pedidos_almacen (
  id_pedido INT NOT NULL AUTO_INCREMENT,
  almacen TINYINT NOT NULL COMMENT '1 = Farmacia hospitalaria, 2 = Farmacia de quirófano (CEYE)',
  estatus VARCHAR(15) NOT NULL DEFAULT 'SOLICITADO' COMMENT 'SOLICITADO, ENVIADO, RECIBIDO, CANCELADO',
  urgente VARCHAR(2) NOT NULL DEFAULT 'NO',
  nota VARCHAR(255) NOT NULL DEFAULT '',
  fecha_pide DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  id_usua_pide INT NOT NULL DEFAULT 0,
  fecha_envio DATETIME NULL,
  id_usua_envia INT NULL,
  fecha_recibe DATETIME NULL,
  id_usua_recibe INT NULL,
  motivo_cancelado VARCHAR(255) NULL,
  PRIMARY KEY (id_pedido), KEY idx_estatus (estatus, almacen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS pedidos_almacen_det (
  id_det INT NOT NULL AUTO_INCREMENT,
  id_pedido INT NOT NULL,
  item_id INT NOT NULL,
  cant_pedida INT NOT NULL,
  cant_enviada INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_det), KEY idx_pedido (id_pedido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS pedidos_almacen_lotes (
  id INT NOT NULL AUTO_INCREMENT,
  id_det INT NOT NULL,
  stock_id INT NOT NULL COMMENT 'Lote de stock_central del que salió',
  lote VARCHAR(60) NOT NULL DEFAULT '',
  caducidad DATE NULL,
  cantidad INT NOT NULL,
  costo DOUBLE(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id), KEY idx_det (id_det)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS devoluciones_central (
  id_dev INT NOT NULL AUTO_INCREMENT,
  almacen TINYINT NOT NULL COMMENT 'Farmacia que devuelve: 1 hospitalaria, 2 quirófano',
  item_id INT NOT NULL,
  cantidad INT NOT NULL,
  lote VARCHAR(60) NOT NULL DEFAULT '',
  caducidad DATE NULL,
  motivo VARCHAR(255) NOT NULL DEFAULT '',
  estatus VARCHAR(10) NOT NULL DEFAULT 'PENDIENTE' COMMENT 'PENDIENTE, ACEPTADA, RECHAZADA',
  fecha DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  id_usua INT NOT NULL DEFAULT 0,
  fecha_resuelve DATETIME NULL,
  id_usua_resuelve INT NULL,
  nota VARCHAR(255) NULL,
  PRIMARY KEY (id_dev), KEY idx_estatus (estatus)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS paquetes_farmacia (
  id_paquete INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(50) NOT NULL,
  item_id INT NOT NULL,
  cantidad INT NOT NULL,
  PRIMARY KEY (id_paquete), KEY idx_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
