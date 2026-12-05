-- =====================================================================
-- Sistema de Préstamo de Equipos - Centro de Teletrabajo Barrial
-- Script de base de datos (MySQL / MariaDB - XAMPP)
-- 11 tablas: 4 catálogos + 3 de la guía + 4 del préstamo
-- Las tarifas de la multa NO van en una tabla: están como constantes en PHP.
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS Angela_PruebaFinal
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE Angela_PruebaFinal;

-- ---------------------------------------------------------------------
-- 1. CATÁLOGOS (tablas que faltaban para las FK de la guía)
-- ---------------------------------------------------------------------

CREATE TABLE roles (
    id_rol     INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE niveles_formacion (
    id_nivel_forma INT AUTO_INCREMENT PRIMARY KEY,
    nombre_nivel   VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE ambientes (
    id_ambiente     INT AUTO_INCREMENT PRIMARY KEY,
    nombre_ambiente VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tipos_pc (
    id_tipo_pc  INT AUTO_INCREMENT PRIMARY KEY,
    nombre_tipo VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. TABLAS DE LA GUÍA (USUARIO, FORMACION, EQUIPOS)
-- ---------------------------------------------------------------------

CREATE TABLE formacion (
    ficha_forma    VARCHAR(10)  PRIMARY KEY,
    nom_forma      VARCHAR(100) NOT NULL,
    id_nivel_forma INT          NOT NULL,
    jornada_forma  ENUM('Mañana','Tarde','Noche') NOT NULL,
    id_ambiente    INT          NOT NULL,
    FOREIGN KEY (id_nivel_forma) REFERENCES niveles_formacion(id_nivel_forma),
    FOREIGN KEY (id_ambiente)    REFERENCES ambientes(id_ambiente)
) ENGINE=InnoDB;

CREATE TABLE usuario (
    documento        VARCHAR(15)  PRIMARY KEY,
    nombres_aprendiz VARCHAR(100) NOT NULL,
    correo_apre      VARCHAR(100) NOT NULL UNIQUE,
    tel_apre         VARCHAR(15)  NOT NULL,
    id_rol           INT          NOT NULL,
    estado_apre      ENUM('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
    ficha            VARCHAR(10)  NOT NULL,
    -- Campos agregados por mí (no vienen en el CSV):
    contrasena       VARCHAR(255) NOT NULL,          -- se guarda cifrada (hash)
    primer_ingreso   TINYINT(1)   NOT NULL DEFAULT 1, -- 1 = debe cambiar la contraseña
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol),
    FOREIGN KEY (ficha)  REFERENCES formacion(ficha_forma)
) ENGINE=InnoDB;

CREATE TABLE equipos (
    serial_pc   VARCHAR(50) PRIMARY KEY,
    codigo_pc   VARCHAR(20) NOT NULL UNIQUE,          -- campo agregado: código interno
    id_tipo_pc  INT         NOT NULL,
    marca_pc    VARCHAR(40) NOT NULL,
    estado_pc   ENUM('Disponible','Prestado','Mantenimiento','Reservado por Turno')
                NOT NULL DEFAULT 'Disponible',
    model_pc    VARCHAR(60) NOT NULL,
    id_ambiente INT         NOT NULL,
    FOREIGN KEY (id_tipo_pc)  REFERENCES tipos_pc(id_tipo_pc),
    FOREIGN KEY (id_ambiente) REFERENCES ambientes(id_ambiente)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. TABLAS DEL PRÉSTAMO
-- ---------------------------------------------------------------------

CREATE TABLE solicitudes (
    id_solicitud       INT AUTO_INCREMENT PRIMARY KEY,
    documento          VARCHAR(15) NOT NULL,          -- aprendiz que solicita
    serial_pc          VARCHAR(50) NOT NULL,          -- equipo solicitado
    horas_solicitadas  TINYINT     NOT NULL,
    fecha_solicitud    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado             ENUM('En espera','Asignada','Rechazada','Cancelada','Vencida')
                       NOT NULL DEFAULT 'En espera',
    motivo_rechazo     VARCHAR(200) NULL,             -- solo si estado = Rechazada
    CHECK (horas_solicitadas BETWEEN 1 AND 8),
    FOREIGN KEY (documento) REFERENCES usuario(documento),
    FOREIGN KEY (serial_pc) REFERENCES equipos(serial_pc)
) ENGINE=InnoDB;

CREATE TABLE prestamos (
    id_prestamo       INT AUTO_INCREMENT PRIMARY KEY,
    id_solicitud      INT      NOT NULL UNIQUE,       -- una solicitud = un préstamo
    fecha_asignacion  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_reclamo     DATETIME NULL,                  -- cuando recoge el equipo
    fecha_limite      DATETIME NULL,                  -- fecha_reclamo + horas
    estado            ENUM('Por entregar','Vigente','Devuelto','Anulado')
                      NOT NULL DEFAULT 'Por entregar',
    FOREIGN KEY (id_solicitud) REFERENCES solicitudes(id_solicitud)
) ENGINE=InnoDB;

CREATE TABLE devoluciones (
    id_devolucion    INT AUTO_INCREMENT PRIMARY KEY,
    id_prestamo      INT      NOT NULL UNIQUE,
    fecha_devolucion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    condicion        ENUM('Bueno','Con daño','Incompleto') NOT NULL,
    observaciones    VARCHAR(200) NULL,
    FOREIGN KEY (id_prestamo) REFERENCES prestamos(id_prestamo)
) ENGINE=InnoDB;

CREATE TABLE multas (
    id_multa          INT AUTO_INCREMENT PRIMARY KEY,
    id_devolucion     INT           NOT NULL UNIQUE,
    horas_semana      INT           NOT NULL DEFAULT 0,  -- horas de retraso lunes a viernes
    horas_fin_semana  INT           NOT NULL DEFAULT 0,  -- horas de retraso sábado y domingo
    valor_total       DECIMAL(10,2) NOT NULL,
    estado            ENUM('Pendiente','Pagada') NOT NULL DEFAULT 'Pendiente',
    fecha_pago        DATETIME NULL,
    FOREIGN KEY (id_devolucion) REFERENCES devoluciones(id_devolucion)
) ENGINE=InnoDB;

-- =====================================================================
-- DATOS INICIALES: roles, catálogos, fichas, usuario inicial y equipos.
-- Usuario inicial para entrar: documento 1000000000 / contraseña Aprendiz123*
-- Los demás aprendices se crean desde el CSV (con la sesión iniciada).
-- =====================================================================
USE Angela_PruebaFinal;
INSERT INTO roles (id_rol, nombre_rol) VALUES
  ('1', 'Aprendiz'),
  ('2', 'Administrador'),
  ('3', 'Encargado');

INSERT INTO niveles_formacion (id_nivel_forma, nombre_nivel) VALUES
  ('1', 'Auxiliar'),
  ('2', 'Operario'),
  ('3', 'Técnico'),
  ('4', 'Tecnólogo'),
  ('5', 'Especialización Tecnológica'),
  ('6', 'Curso Complementario'),
  ('7', 'Profundización Técnica'),
  ('8', 'Formación Virtual'),
  ('9', 'Articulación con la Media'),
  ('10', 'Formación Titulada Especial');

INSERT INTO ambientes (id_ambiente, nombre_ambiente) VALUES
  ('1', 'Sala de Sistemas 1'),
  ('2', 'Sala de Sistemas 2'),
  ('3', 'Sala de Sistemas 3'),
  ('4', 'Laboratorio de Redes'),
  ('5', 'Aula 101'),
  ('6', 'Aula 102'),
  ('7', 'Aula 201'),
  ('8', 'Aula 202'),
  ('9', 'Auditorio'),
  ('10', 'Biblioteca');

INSERT INTO tipos_pc (id_tipo_pc, nombre_tipo) VALUES
  ('1', 'Portátil'),
  ('2', 'Computador de Escritorio'),
  ('3', 'Todo en Uno'),
  ('4', 'Tablet'),
  ('5', 'Mini PC'),
  ('6', 'Estación de Trabajo'),
  ('7', 'Chromebook'),
  ('8', 'Portátil 2 en 1'),
  ('9', 'Portátil Gamer'),
  ('10', 'Netbook');

INSERT INTO formacion (ficha_forma, nom_forma, id_nivel_forma, jornada_forma, id_ambiente) VALUES
  ('3311947', 'Análisis y Desarrollo de Software', '4', 'Mañana', '1'),
  ('3311948', 'Gestión de Redes de Datos', '4', 'Tarde', '4'),
  ('3311949', 'Producción Multimedia', '4', 'Noche', '3'),
  ('3311950', 'Mantenimiento de Equipos de Cómputo', '3', 'Mañana', '2'),
  ('3311951', 'Programación de Software', '3', 'Tarde', '2'),
  ('3311952', 'Gestión Empresarial', '4', 'Noche', '5'),
  ('3311953', 'Contabilización de Operaciones Comerciales y Financieras', '3', 'Mañana', '6'),
  ('3311954', 'Asistencia Administrativa', '3', 'Tarde', '7'),
  ('3311955', 'Gestión Logística', '4', 'Mañana', '8'),
  ('3311956', 'Animación Digital', '4', 'Noche', '3');

-- Usuario inicial para poder entrar al sistema y cargar el CSV de aprendices
-- Documento: 1000000000   Contraseña: Aprendiz123*   (ya no pide cambiarla: primer_ingreso = 0)
INSERT INTO usuario (documento, nombres_aprendiz, correo_apre, tel_apre, id_rol, estado_apre, ficha, contrasena, primer_ingreso) VALUES
  ('1000000000', 'Aprendiz Inicial', 'aprendiz@sistema.com', '3000000000', 1, 'Activo', '3311947', '$2y$10$sRTpSexzdKa7XoQC9oHgEOgaLm.pXr4N5XOmUefl2JXFQbVOdlX92', 0);

INSERT INTO equipos (serial_pc, codigo_pc, id_tipo_pc, marca_pc, estado_pc, model_pc, id_ambiente) VALUES
  ('SN-HP-0001', 'PC-001', '1', 'HP', 'Disponible', 'ProBook 450', '1'),
  ('SN-LE-0002', 'PC-002', '1', 'Lenovo', 'Disponible', 'ThinkPad E14', '2'),
  ('SN-DE-0003', 'PC-003', '2', 'Dell', 'Disponible', 'OptiPlex 3080', '3'),
  ('SN-AS-0004', 'PC-004', '3', 'Asus', 'Disponible', 'AiO 24', '1'),
  ('SN-AC-0005', 'PC-005', '1', 'Acer', 'Disponible', 'Aspire 5', '2'),
  ('SN-HP-0006', 'PC-006', '5', 'HP', 'Disponible', 'Mini M70', '3'),
  ('SN-LE-0007', 'PC-007', '8', 'Lenovo', 'Disponible', 'Chromebook 14', '1'),
  ('SN-DE-0008', 'PC-008', '1', 'Dell', 'Disponible', 'IdeaPad Flex', '2'),
  ('SN-AS-0009', 'PC-009', '2', 'Asus', 'Disponible', 'Vostro 3510', '3'),
  ('SN-AC-0010', 'PC-010', '1', 'Acer', 'Disponible', 'ProDesk 400', '1');
