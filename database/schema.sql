-- Hotel Aurora - Esquema y datos iniciales
-- Importar en phpMyAdmin o con: mysql -u root < database/schema.sql
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS hotel_aurora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_aurora;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reserva_servicios, reservas, reservas_bar, reservas_restaurante,
                     servicios_extra, bar_productos, platos, habitaciones, usuarios;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    apellido VARCHAR(60) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    telefono VARCHAR(25) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE habitaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(10) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL,
    tipo ENUM('Simple','Doble','Suite','Familiar') NOT NULL,
    descripcion TEXT NOT NULL,
    precio_noche DECIMAL(10,2) NOT NULL,
    capacidad TINYINT NOT NULL DEFAULT 2,
    comodidades VARCHAR(255) DEFAULT NULL,
    imagen VARCHAR(60) NOT NULL,
    estado ENUM('activa','mantenimiento') NOT NULL DEFAULT 'activa'
) ENGINE=InnoDB;

CREATE TABLE servicios_extra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(200) DEFAULT NULL,
    precio DECIMAL(10,2) NOT NULL,
    tipo_cobro ENUM('por_noche','por_reserva') NOT NULL DEFAULT 'por_reserva'
) ENGINE=InnoDB;

CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    habitacion_id INT NOT NULL,
    fecha_entrada DATE NOT NULL,
    fecha_salida DATE NOT NULL,
    huespedes TINYINT NOT NULL DEFAULT 1,
    noches SMALLINT NOT NULL,
    documento VARCHAR(30) NOT NULL,
    telefono VARCHAR(25) NOT NULL,
    metodo_pago ENUM('tarjeta','efectivo','transferencia') NOT NULL DEFAULT 'tarjeta',
    solicitudes TEXT DEFAULT NULL,
    precio_habitacion DECIMAL(10,2) NOT NULL,
    precio_extras DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_total DECIMAL(10,2) NOT NULL,
    estado ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (habitacion_id) REFERENCES habitaciones(id) ON DELETE RESTRICT,
    INDEX idx_fechas (habitacion_id, fecha_entrada, fecha_salida)
) ENGINE=InnoDB;

CREATE TABLE reserva_servicios (
    reserva_id INT NOT NULL,
    servicio_id INT NOT NULL,
    precio_aplicado DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (reserva_id, servicio_id),
    FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE,
    FOREIGN KEY (servicio_id) REFERENCES servicios_extra(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bar_productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    categoria ENUM('Cocteles','Vinos','Cervezas','Sin alcohol') NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    icono VARCHAR(10) NOT NULL DEFAULT '🍸'
) ENGINE=InnoDB;

CREATE TABLE reservas_bar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    personas TINYINT NOT NULL,
    zona ENUM('Barra','Terraza','Salón privado') NOT NULL DEFAULT 'Barra',
    ocasion VARCHAR(120) DEFAULT NULL,
    estado ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE platos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    categoria ENUM('Entradas','Platos de fondo','Postres','Bebidas') NOT NULL,
    descripcion VARCHAR(220) NOT NULL,
    precio DECIMAL(10,2) NOT NULL,
    icono VARCHAR(10) NOT NULL DEFAULT '🍽️',
    popular TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE reservas_restaurante (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    personas TINYINT NOT NULL,
    notas VARCHAR(255) DEFAULT NULL,
    estado ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===================== DATOS INICIALES =====================
INSERT INTO habitaciones (numero, nombre, tipo, descripcion, precio_noche, capacidad, comodidades, imagen) VALUES
('101','Habitación Simple Andina','Simple','Espacio acogedor y luminoso, ideal para viajeros que buscan descanso y practicidad con vista al jardín.',120.00,1,'Cama individual,Wi-Fi,TV 42",Escritorio,Baño privado','hab-simple'),
('102','Habitación Simple Jardín','Simple','Decoración cálida con detalles artesanales, escritorio de trabajo y baño con ducha de lluvia.',135.00,1,'Cama individual,Wi-Fi,Cafetera,Caja fuerte,Baño privado','hab-simple'),
('201','Habitación Doble Clásica','Doble','Cama matrimonial amplia y confortable, con balcón y vista a las montañas.',210.00,2,'Cama queen,Balcón,Wi-Fi,TV 50",Minibar','hab-doble'),
('202','Habitación Doble Superior','Doble','Más espacio y mejor vista: sala de estar, ropa de cama premium y baño con tina.',250.00,2,'Cama king,Sala de estar,Tina,Wi-Fi,Minibar','hab-doble'),
('301','Suite Junior Aurora','Suite','Suite con dormitorio independiente, sala y terraza privada para disfrutar de los atardeceres.',380.00,3,'Cama king,Terraza privada,Sala,Jacuzzi,Wi-Fi','hab-suite'),
('302','Suite Presidencial','Suite','La experiencia más exclusiva: 70 m², comedor, jacuzzi panorámico y servicio de mayordomo.',650.00,4,'Cama king,Jacuzzi panorámico,Comedor,Mayordomo,Vista 360°','hab-suite'),
('401','Habitación Familiar Montaña','Familiar','Pensada para familias: dos ambientes conectados, camas para todos y zona de juegos.',320.00,4,'2 camas dobles,Zona de juegos,Wi-Fi,TV 50",Refrigerador','hab-familiar'),
('402','Habitación Familiar Deluxe','Familiar','Amplio espacio para hasta 5 personas, con kitchenette y balcón con vista al valle.',390.00,5,'3 camas,Kitchenette,Balcón,Wi-Fi,Smart TV','hab-familiar');

INSERT INTO servicios_extra (nombre, descripcion, precio, tipo_cobro) VALUES
('Desayuno buffet','Buffet completo con productos locales y frutas de temporada',35.00,'por_noche'),
('Traslado aeropuerto','Recojo o traslado privado desde/hacia el aeropuerto',80.00,'por_reserva'),
('Circuito de spa','Sauna, hidromasaje y masaje relajante de 45 minutos',150.00,'por_reserva'),
('Late check-out','Salida extendida hasta las 18:00',60.00,'por_reserva'),
('Cena romántica','Cena de 3 tiempos con decoración especial en terraza',220.00,'por_reserva'),
('Cama extra','Cama adicional con ropa de cama completa',50.00,'por_noche');

INSERT INTO bar_productos (nombre, categoria, descripcion, precio, icono) VALUES
('Pisco Sour Aurora','Cocteles','Pisco quebranta, limón, jarabe de goma y clara de huevo con amargo de angostura.',28.00,'🍸'),
('Chilcano de Maracuyá','Cocteles','Pisco, ginger ale, jugo de maracuyá y rodajas de limón.',26.00,'🍹'),
('Mojito Andino','Cocteles','Ron blanco, hierbabuena, limón y un toque de huacatay.',30.00,'🍃'),
('Negroni Clásico','Cocteles','Gin, vermut rojo y Campari con piel de naranja.',34.00,'🥃'),
('Malbec Reserva (copa)','Vinos','Tinto intenso con notas de ciruela y especias.',32.00,'🍷'),
('Sauvignon Blanc (copa)','Vinos','Blanco fresco y frutal, perfecto para la terraza.',30.00,'🥂'),
('Espumante Brut (copa)','Vinos','Burbujas finas y secas para brindar.',36.00,'🍾'),
('Cerveza Artesanal IPA','Cervezas','Cerveza local de lúpulo marcado y final amargo.',20.00,'🍺'),
('Cerveza de Quinua','Cervezas','Rubia ligera elaborada con quinua de la región.',18.00,'🍻'),
('Limonada de Hierbabuena','Sin alcohol','Limonada frozen con hierbabuena fresca.',14.00,'🍋'),
('Mocktail Tropical','Sin alcohol','Piña, maracuyá, granadina y soda.',16.00,'🧃');

INSERT INTO platos (nombre, categoria, descripcion, precio, icono, popular) VALUES
('Ceviche Aurora','Entradas','Pescado fresco marinado en limón con ají limo, cebolla morada, camote y choclo.',42.00,'🐟',1),
('Causa Limeña','Entradas','Papa amarilla prensada rellena de pollo, palta y mayonesa casera.',28.00,'🥑',0),
('Tequeños de Queso Andino','Entradas','Crujientes masitas rellenas de queso con salsa de palta.',24.00,'🧀',0),
('Crema de Zapallo','Entradas','Sopa cremosa de zapallo con crutones y un toque de jengibre.',22.00,'🥣',0),
('Lomo Saltado','Platos de fondo','Lomo fino flameado con cebolla, tomate y ají amarillo, con arroz y papas fritas.',58.00,'🥩',1),
('Ají de Gallina','Platos de fondo','Pollo deshilachado en cremosa salsa de ají amarillo con arroz y aceitunas.',46.00,'🍛',1),
('Trucha a la Parrilla','Platos de fondo','Trucha fresca de la región con puré rústico y ensalada tibia.',54.00,'🐠',0),
('Alpaca al Vino Tinto','Platos de fondo','Medallones de alpaca en reducción de vino tinto con papas nativas.',72.00,'🍖',0),
('Risotto de Hongos','Platos de fondo','Arroz cremoso con hongos silvestres y parmesano. Opción vegetariana.',48.00,'🍄',0),
('Suspiro a la Limeña','Postres','Dulce de leche aterciopelado coronado con merengue al oporto.',22.00,'🍮',1),
('Cheesecake de Maracuyá','Postres','Base de galleta, crema suave y cobertura de maracuyá.',24.00,'🍰',0),
('Volcán de Chocolate','Postres','Bizcocho tibio con corazón líquido de chocolate y helado de vainilla.',26.00,'🍫',0),
('Chicha Morada','Bebidas','Refresco tradicional de maíz morado con piña y canela.',12.00,'🥤',0),
('Jugo de Frutas Frescas','Bebidas','Elige entre naranja, papaya, piña o maracuyá.',14.00,'🍊',0),
('Café de Altura','Bebidas','Espresso o americano de granos cultivados en la selva alta.',10.00,'☕',0);

-- Usuarios de prueba (contraseña: Demo1234)
INSERT INTO usuarios (nombre, apellido, email, telefono, password, rol) VALUES
('Cliente','Demo','cliente@hotelaurora.com','987654321','$2y$10$ZN6gpor3bftCNdSyCxobNumxix1PD1lFP8IUK08zNq5V4atjs0fiS','cliente');
