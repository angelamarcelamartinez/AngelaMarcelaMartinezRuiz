-- =====================================================================
-- Sistema de Préstamo de Equipos - Centro de Teletrabajo Barrial
-- Script de base de datos (MySQL / MariaDB - XAMPP)
-- 11 tablas: 4 catálogos + 3 de la guía + 4 del préstamo
-- Las tarifas de la multa NO van en una tabla: están como constantes en PHP.
-- =====================================================================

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
