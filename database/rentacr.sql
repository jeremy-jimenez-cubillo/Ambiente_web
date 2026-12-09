-- RentaCR: instalacion completa desde cero (MariaDB 10.4 / XAMPP)

CREATE DATABASE IF NOT EXISTS rentacr CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE rentacr;
SET NAMES utf8mb4;

CREATE TABLE TarjetasClientes (
    idTarjeta INT AUTO_INCREMENT PRIMARY KEY,
    titular VARCHAR(100) NOT NULL,
    ultimos4 CHAR(4) NOT NULL,
    vencimiento CHAR(7) NOT NULL,
    idCliente INT NOT NULL,
    FOREIGN KEY (idCliente) REFERENCES Clientes(idCliente)
);

CREATE TABLE CategoriasClientes (
  idCategoriasClientes INT AUTO_INCREMENT PRIMARY KEY,
  descripcionCategoria VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE Categorias (
  idCategoria INT AUTO_INCREMENT PRIMARY KEY,
  nombreCategoria VARCHAR(50) NOT NULL UNIQUE,
  descripcion VARCHAR(255),
  tarifaDia DECIMAL(10,2) NOT NULL,
  deposito DECIMAL(10,2) NOT NULL,
  costoAlquilerDiario DECIMAL(10,2) NOT NULL,
  CONSTRAINT chk_categorias_montos CHECK (tarifaDia >= 0 AND deposito >= 0 AND costoAlquilerDiario >= 0)
);

CREATE TABLE Sucursales (
  idSucursal INT AUTO_INCREMENT PRIMARY KEY,
  nombreSucursal VARCHAR(100) NOT NULL,
  provincia VARCHAR(50) NOT NULL,
  direccion VARCHAR(255) NOT NULL,
  telefono VARCHAR(20) NOT NULL
);

CREATE TABLE Empleados (
  idEmpleado INT AUTO_INCREMENT PRIMARY KEY,
  nombreEmpleado VARCHAR(100) NOT NULL,
  identificacion VARCHAR(20) NOT NULL UNIQUE,
  puesto VARCHAR(50) NOT NULL,
  telefono VARCHAR(20),
  idSucursal INT NOT NULL,
  CONSTRAINT fk_empleados_sucursal FOREIGN KEY (idSucursal) REFERENCES Sucursales(idSucursal)
);

CREATE TABLE Vehiculos (
  idVehiculo INT AUTO_INCREMENT PRIMARY KEY,
  placa VARCHAR(10) NOT NULL UNIQUE,
  marca VARCHAR(50) NOT NULL,
  modelo VARCHAR(50) NOT NULL,
  anio SMALLINT NOT NULL,
  color VARCHAR(30),
  transmision ENUM('Manual', 'Automática') NOT NULL,
  capacidadPasajeros INT NULL,
  imagen VARCHAR(255) NULL,
  video VARCHAR(255) NULL,
  kilometraje INT NOT NULL DEFAULT 0,
  estado ENUM('Disponible', 'Alquilado', 'Mantenimiento') NOT NULL DEFAULT 'Disponible',
  idCategoria INT NOT NULL,
  idSucursal INT NOT NULL,
  CONSTRAINT chk_vehiculos_datos CHECK (anio BETWEEN 1990 AND 2100 AND kilometraje >= 0),
  CONSTRAINT fk_vehiculos_categoria FOREIGN KEY (idCategoria) REFERENCES Categorias(idCategoria),
  CONSTRAINT fk_vehiculos_sucursal FOREIGN KEY (idSucursal) REFERENCES Sucursales(idSucursal)
);

CREATE TABLE Clientes (
  idCliente INT AUTO_INCREMENT PRIMARY KEY,
  nombreCliente VARCHAR(100) NOT NULL,
  identificacion VARCHAR(20) NOT NULL UNIQUE,
  correo VARCHAR(100) NOT NULL UNIQUE,
  contrasena VARCHAR(255) NULL,
  telefono VARCHAR(20),
  fechaNacimiento DATE NOT NULL,
  numeroLicencia VARCHAR(30) NOT NULL,
  vencimientoLicencia DATE NOT NULL,
  idCategoriasClientes INT NOT NULL,
  CONSTRAINT fk_clientes_categoria FOREIGN KEY (idCategoriasClientes) REFERENCES CategoriasClientes(idCategoriasClientes)
);

CREATE TABLE TiposCargo (
  idTipoCargo INT AUTO_INCREMENT PRIMARY KEY,
  nombreTipoCargo VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE MetodosPago (
  idMetodoPago INT AUTO_INCREMENT PRIMARY KEY,
  nombreMetodoPago VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE Facturas (
  idFactura INT AUTO_INCREMENT PRIMARY KEY,
  fechaFactura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  montoAlquiler DECIMAL(12,2) NOT NULL,
  montoCargosExtra DECIMAL(12,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(12,2) NOT NULL,
  impuesto DECIMAL(12,2) NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  estadoPago ENUM('Pendiente', 'Parcial', 'Pagada') NOT NULL DEFAULT 'Pendiente',
  idCliente INT NOT NULL,
  CONSTRAINT chk_facturas_montos CHECK (montoAlquiler >= 0 AND montoCargosExtra >= 0 AND subtotal >= 0 AND impuesto >= 0 AND total >= 0),
  CONSTRAINT fk_facturas_cliente FOREIGN KEY (idCliente) REFERENCES Clientes(idCliente)
);

CREATE TABLE ReservaAlquileres (
  idAlquiler INT AUTO_INCREMENT PRIMARY KEY,
  idReservas INT NULL UNIQUE,
  fechaReserva DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diasReservado INT NOT NULL,
  fechaEntrega DATETIME NULL,
  fechaInicio DATETIME NOT NULL,
  fechaDevolucion DATETIME NULL,
  fechaFin DATETIME NOT NULL,
  kilometrajeSalida INT NULL,
  kilometrajeRetorno INT NULL,
  combustibleSalida VARCHAR(20) NULL,
  combustibleRetorno VARCHAR(20) NULL,
  observacionesSalida VARCHAR(255) NULL,
  observacionesRetorno VARCHAR(255) NULL,
  estado ENUM('Reservada', 'En curso', 'Finalizada', 'Cancelada') NOT NULL DEFAULT 'Reservada',
  diasCobrados INT NULL,
  PorcentajeDescuento DECIMAL(5,2) NOT NULL DEFAULT 0,
  idEmpleado INT NULL,
  idCliente INT NOT NULL,
  idSucursal_Salida INT NOT NULL,
  idSucursal_Entrega INT NOT NULL,
  idVehiculo INT NOT NULL,
  idFactura INT NULL,
  CONSTRAINT chk_reserva_datos CHECK (diasReservado > 0 AND fechaFin > fechaInicio AND PorcentajeDescuento BETWEEN 0 AND 100),
  CONSTRAINT fk_reserva_empleado FOREIGN KEY (idEmpleado) REFERENCES Empleados(idEmpleado),
  CONSTRAINT fk_reserva_cliente FOREIGN KEY (idCliente) REFERENCES Clientes(idCliente),
  CONSTRAINT fk_reserva_sucursal_salida FOREIGN KEY (idSucursal_Salida) REFERENCES Sucursales(idSucursal),
  CONSTRAINT fk_reserva_sucursal_entrega FOREIGN KEY (idSucursal_Entrega) REFERENCES Sucursales(idSucursal),
  CONSTRAINT fk_reserva_vehiculo FOREIGN KEY (idVehiculo) REFERENCES Vehiculos(idVehiculo),
  CONSTRAINT fk_reserva_factura FOREIGN KEY (idFactura) REFERENCES Facturas(idFactura)
);

CREATE TABLE CargosExtra (
  idCargoExtra INT AUTO_INCREMENT PRIMARY KEY,
  descripcion VARCHAR(255) NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  idAlquiler INT NOT NULL,
  idTipoCargo INT NOT NULL,
  CONSTRAINT chk_cargos_monto CHECK (monto >= 0),
  CONSTRAINT fk_cargos_alquiler FOREIGN KEY (idAlquiler) REFERENCES ReservaAlquileres(idAlquiler),
  CONSTRAINT fk_cargos_tipo FOREIGN KEY (idTipoCargo) REFERENCES TiposCargo(idTipoCargo)
);

CREATE TABLE Pagos (
  idPago INT AUTO_INCREMENT PRIMARY KEY,
  fechaPago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  monto DECIMAL(12,2) NOT NULL,
  referencia VARCHAR(50),
  idFactura INT NOT NULL,
  idMetodoPago INT NOT NULL,
  CONSTRAINT chk_pagos_monto CHECK (monto > 0),
  CONSTRAINT fk_pagos_factura FOREIGN KEY (idFactura) REFERENCES Facturas(idFactura),
  CONSTRAINT fk_pagos_metodo FOREIGN KEY (idMetodoPago) REFERENCES MetodosPago(idMetodoPago)
);

INSERT INTO CategoriasClientes (descripcionCategoria) VALUES
('Turista extranjero'),
('Cliente nacional'),
('Vehículo de sustitución');

INSERT INTO Categorias (nombreCategoria, descripcion, tarifaDia, deposito, costoAlquilerDiario) VALUES
('Autos económicos', 'Vehículos compactos de bajo consumo para ciudad y carretera.', 22000.00, 150000.00, 22000.00),
('Camionetas', 'Vehículos 4x4 y pickups para zonas rurales y de montaña.', 38000.00, 250000.00, 38000.00),
('Autos de lujo/Deportivos', 'Vehículos de gama alta y deportivos.', 65000.00, 500000.00, 65000.00),
('Transporte de carga pesada', 'Camiones livianos para traslado de mercadería.', 55000.00, 400000.00, 55000.00);

INSERT INTO Sucursales (nombreSucursal, provincia, direccion, telefono) VALUES
('RentaCR San José Centro', 'San José', 'Avenida Segunda, 200 m norte del Teatro Nacional', '2222-1001'),
('RentaCR Aeropuerto Juan Santamaría', 'Alajuela', 'Frente a la terminal de llegadas, Alajuela', '2222-1002'),
('RentaCR Liberia', 'Guanacaste', '500 m al este del Aeropuerto Daniel Oduber', '2222-1003'),
('RentaCR Jacó', 'Puntarenas', 'Calle Principal, 100 m sur del Banco Nacional', '2222-1004');

INSERT INTO Empleados (nombreEmpleado, identificacion, puesto, telefono, idSucursal) VALUES
('Carlos Mora Vargas', '1-0850-0123', 'Gerente de sucursal', '8801-1001', 1),
('Lucía Rojas Chaves', '2-0712-0456', 'Agente de alquiler', '8801-1002', 2),
('Andrés Solano Jiménez', '1-1034-0789', 'Agente de alquiler', '8801-1003', 2),
('Marta Quesada Brenes', '5-0398-0221', 'Agente de alquiler', '8801-1004', 3),
('Diego Alfaro Campos', '6-0245-0310', 'Encargado de flota', '8801-1005', 4),
('Valeria Núñez Arias', '1-1120-0645', 'Agente de alquiler', '8801-1006', 1);

INSERT INTO Vehiculos (placa, marca, modelo, anio, color, transmision, kilometraje, estado, idCategoria, idSucursal) VALUES
('BKR123', 'Toyota', 'Yaris', 2023, 'Blanco', 'Automática', 12850, 'Disponible', 1, 1),
('BLM456', 'Hyundai', 'Accent', 2022, 'Gris', 'Manual', 30400, 'Disponible', 1, 2),
('BNP789', 'Suzuki', 'Swift', 2024, 'Rojo', 'Manual', 6200, 'Disponible', 1, 3),
('CDF321', 'Toyota', 'Hilux', 2023, 'Negro', 'Automática', 22100, 'Disponible', 2, 2),
('CGH654', 'Nissan', 'Frontier', 2022, 'Plateado', 'Manual', 41800, 'Mantenimiento', 2, 3),
('CJK987', 'Toyota', 'Prado', 2024, 'Blanco', 'Automática', 9500, 'Alquilado', 2, 3),
('DLP111', 'BMW', '330i', 2024, 'Azul', 'Automática', 7300, 'Disponible', 3, 1),
('DMQ222', 'Mazda', 'MX-5', 2023, 'Rojo', 'Manual', 11900, 'Disponible', 3, 4),
('EST333', 'Isuzu', 'NPR', 2022, 'Blanco', 'Manual', 58200, 'Disponible', 4, 4),
('EUV444', 'Hino', '300', 2023, 'Blanco', 'Manual', 33100, 'Disponible', 4, 2);

INSERT INTO Clientes (nombreCliente, identificacion, correo, telefono, fechaNacimiento, numeroLicencia, vencimientoLicencia, idCategoriasClientes) VALUES
('John Miller', 'P-48271936', 'john.miller@correo.com', '+1 555-0142', '1988-04-12', 'US-D4421987', '2029-04-12', 1),
('María Fernanda Araya', '1-0987-0654', 'maria.araya@correo.com', '8890-1122', '1992-09-03', 'CR-0987654', '2028-09-03', 2),
('Pedro Salazar Quesada', '2-0654-0321', 'pedro.salazar@correo.com', '8890-3344', '1985-01-27', 'CR-0654321', '2027-01-27', 3),
('Sofía Castro Ugalde', '1-1230-0987', 'sofia.castro@correo.com', '8890-5566', '1995-06-18', 'CR-1230987', '2030-06-18', 2),
('Emma Schneider', 'P-C3R49571', 'emma.schneider@correo.com', '+49 151-5550', '1990-11-30', 'DE-B9937461', '2031-11-30', 1),
('Luis Brenes Alfaro', '1-0765-0432', 'luis.brenes@correo.com', '8890-7788', '1980-03-09', 'CR-0765432', '2027-03-09', 2);

INSERT INTO TiposCargo (nombreTipoCargo) VALUES
('Combustible faltante'),
('Conductor adicional'),
('Entrega en otra sucursal'),
('Limpieza'),
('Seguro adicional');

INSERT INTO MetodosPago (nombreMetodoPago) VALUES
('Efectivo'),
('Tarjeta de crédito'),
('Tarjeta de débito'),
('SINPE Móvil'),
('Transferencia bancaria');

INSERT INTO Facturas (fechaFactura, montoAlquiler, montoCargosExtra, subtotal, impuesto, total, estadoPago, idCliente) VALUES
('2026-11-15 09:30:00', 110000.00,  8000.00, 118000.00, 15340.00, 133340.00, 'Pagada', 1),
('2026-11-22 17:10:00', 102600.00,  5000.00, 107600.00, 13988.00, 121588.00, 'Pagada', 2),
('2026-11-29 11:45:00', 146300.00, 15000.00, 161300.00, 20969.00, 182269.00, 'Parcial', 3),
('2026-12-01 10:20:00', 260000.00,     0.00, 260000.00, 33800.00, 293800.00, 'Pagada', 4);

INSERT INTO ReservaAlquileres
(idReservas, fechaReserva, diasReservado, fechaEntrega, fechaInicio, fechaDevolucion, fechaFin,
 kilometrajeSalida, kilometrajeRetorno, combustibleSalida, combustibleRetorno, observacionesSalida, observacionesRetorno,
 estado, diasCobrados, PorcentajeDescuento, idEmpleado, idCliente, idSucursal_Salida, idSucursal_Entrega, idVehiculo, idFactura)
VALUES
(1001, '2026-11-01 14:00:00', 5, '2026-11-10 08:15:00', '2026-11-10 08:00:00', '2026-11-15 09:00:00', '2026-11-15 08:00:00',
 12000, 12850, 'Lleno', '3/4', 'Sin daños visibles', 'Combustible por debajo del nivel de salida',
 'Finalizada', 5, 0.00, 6, 1, 1, 1, 1, 1),
(1002, '2026-11-12 10:30:00', 3, '2026-11-19 09:05:00', '2026-11-19 09:00:00', '2026-11-22 16:30:00', '2026-11-22 09:00:00',
 21500, 22100, 'Lleno', 'Lleno', 'Raspón leve en puerta trasera (ya registrado)', 'Sin novedades',
 'Finalizada', 3, 10.00, 2, 2, 2, 2, 4, 2),
(1003, '2026-11-20 16:45:00', 7, '2026-11-22 10:00:00', '2026-11-22 10:00:00', '2026-11-29 10:30:00', '2026-11-29 10:00:00',
 29800, 30400, 'Lleno', 'Lleno', 'Vehículo de sustitución por reparación del auto del cliente', 'Entregado en otra sucursal',
 'Finalizada', 7, 5.00, 3, 3, 1, 2, 2, 3),
(1004, '2026-11-25 09:00:00', 4, '2026-11-27 08:00:00', '2026-11-27 08:00:00', '2026-12-01 08:30:00', '2026-12-01 08:00:00',
 7000, 7300, 'Lleno', 'Lleno', 'Sin daños visibles', 'Sin novedades',
 'Finalizada', 4, 0.00, 6, 4, 1, 1, 7, 4),
(1005, '2026-11-28 12:15:00', 7, '2026-12-04 10:00:00', '2026-12-04 10:00:00', NULL, '2026-12-11 10:00:00',
 9400, NULL, 'Lleno', NULL, 'Sin daños visibles', NULL,
 'En curso', NULL, 0.00, 4, 5, 3, 3, 6, NULL),
(1006, '2026-12-03 15:20:00', 3, NULL, '2026-12-20 08:00:00', NULL, '2026-12-23 08:00:00',
 NULL, NULL, NULL, NULL, NULL, NULL,
 'Reservada', NULL, 0.00, 5, 6, 4, 4, 9, NULL);

INSERT INTO CargosExtra (descripcion, monto, idAlquiler, idTipoCargo) VALUES
('Combustible faltante al retorno', 8000.00, 1, 1),
('Conductor adicional por 3 días', 5000.00, 2, 2),
('Entrega del vehículo en la sucursal del aeropuerto', 15000.00, 3, 3);

INSERT INTO Pagos (fechaPago, monto, referencia, idFactura, idMetodoPago) VALUES
('2026-11-15 09:45:00', 133340.00, 'TC-884201', 1, 2),
('2026-11-22 17:20:00', 121588.00, 'SINPE-552310', 2, 4),
('2026-11-29 11:50:00', 100000.00, NULL, 3, 1),
('2026-12-01 10:30:00', 293800.00, 'TC-884977', 4, 2);

-- Actualizacion del catalogo de vehiculos
UPDATE Vehiculos SET capacidadPasajeros = 5, imagen = 'img/vehiculos/yaris.jpg' WHERE idVehiculo = 1;
UPDATE Vehiculos SET capacidadPasajeros = 5, imagen = 'img/vehiculos/accent.jpg' WHERE idVehiculo = 2;
UPDATE Vehiculos SET capacidadPasajeros = 5, imagen = 'img/vehiculos/swift.jpg' WHERE idVehiculo = 3;
UPDATE Vehiculos SET capacidadPasajeros = 5, imagen = 'img/vehiculos/hilux.jpg' WHERE idVehiculo = 4;
UPDATE Vehiculos SET capacidadPasajeros = 5, imagen = 'img/vehiculos/frontier.jpg' WHERE idVehiculo = 5;
UPDATE Vehiculos SET capacidadPasajeros = 7, imagen = 'img/vehiculos/prado.jpg' WHERE idVehiculo = 6;
UPDATE Vehiculos SET capacidadPasajeros = 5, imagen = 'img/vehiculos/bmw.jpg' WHERE idVehiculo = 7;
UPDATE Vehiculos SET capacidadPasajeros = 2, imagen = 'img/vehiculos/mazda.jpg' WHERE idVehiculo = 8;
UPDATE Vehiculos SET capacidadPasajeros = 3, imagen = 'img/vehiculos/isuzu.jpg' WHERE idVehiculo = 9;
UPDATE Vehiculos SET capacidadPasajeros = 3, imagen = 'img/vehiculos/hino.jpg' WHERE idVehiculo = 10;

-- Tablas de la seccion Acerca de

CREATE TABLE IF NOT EXISTS PreguntasFrecuentes (
    idPregunta INT AUTO_INCREMENT PRIMARY KEY,
    preguntaEs VARCHAR(255) NOT NULL,
    respuestaEs TEXT NOT NULL,
    preguntaEn VARCHAR(255) NOT NULL,
    respuestaEn TEXT NOT NULL,
    orden TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS RedesSociales (
    idRed INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL,
    url VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS MensajesContacto (
    idMensaje INT AUTO_INCREMENT PRIMARY KEY,
    idCliente INT NULL,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    tipo ENUM('Sugerencia','Reclamo','Consulta') NOT NULL,
    mensaje VARCHAR(500) NOT NULL,
    fechaEnvio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('Nuevo','En revisión','Respondido') NOT NULL DEFAULT 'Nuevo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO PreguntasFrecuentes (preguntaEs, respuestaEs, preguntaEn, respuestaEn, orden)
SELECT * FROM (
    SELECT '¿Cómo reservo un vehículo?' AS a,
           'Elija un vehículo en el listado, complete el formulario con las fechas y horas de recogida y entrega, y confirme la reserva en el resumen.' AS b,
           'How do I book a vehicle?' AS c,
           'Choose a vehicle from the list, fill in the form with the pick-up and return dates and times, and confirm the booking on the summary page.' AS d,
           1 AS e
    UNION ALL SELECT '¿Necesito una cuenta para alquilar?',
           'Sí. Para confirmar una reserva debe registrarse e iniciar sesión. Desde su perfil puede revisar y editar sus datos.',
           'Do I need an account to rent?',
           'Yes. To confirm a booking you must sign up and log in. From your profile you can review and edit your information.', 2
    UNION ALL SELECT '¿Qué tipos de vehículos ofrecen?',
           'Autos económicos, camionetas, autos de lujo y deportivos, y transporte de carga pesada.',
           'What types of vehicles do you offer?',
           'Economy cars, SUVs and pick-ups, luxury and sports cars, and heavy cargo transport.', 3
    UNION ALL SELECT '¿Puedo alquilar si mi vehículo está en reparación?',
           'Sí. RentaCR atiende a quienes necesitan un vehículo temporal por un accidente o reparación, con periodos flexibles.',
           'Can I rent while my car is being repaired?',
           'Yes. RentaCR serves people who need a temporary vehicle because of an accident or repair, with flexible periods.', 4
    UNION ALL SELECT '¿Puedo ver el resumen antes de confirmar?',
           'Sí. Al presionar alquilar se muestra un resumen con el vehículo, las fechas y el total para que lo revise.',
           'Can I see a summary before confirming?',
           'Yes. When you press rent, a summary with the vehicle, dates and total is shown for you to review.', 5
    UNION ALL SELECT '¿Cómo envío una sugerencia o reclamo?',
           'Use el formulario de contacto de esta página o escríbanos por teléfono o correo.',
           'How do I send a suggestion or complaint?',
           'Use the contact form on this page or reach us by phone or email.', 6
) AS datos
WHERE NOT EXISTS (SELECT 1 FROM PreguntasFrecuentes);

INSERT INTO RedesSociales (nombre, url)
SELECT * FROM (
    SELECT 'Facebook' AS a, 'https://www.facebook.com/' AS b
    UNION ALL SELECT 'Instagram', 'https://www.instagram.com/'
    UNION ALL SELECT 'WhatsApp', 'https://www.whatsapp.com/'
) AS datos
WHERE NOT EXISTS (SELECT 1 FROM RedesSociales);
