USE rentacr;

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
