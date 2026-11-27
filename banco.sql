-- HelpDesk TI: banco MySQL / MariaDB
-- Importe no phpMyAdmin (aba Importar) ou rode no MySQL.
-- A PRIMEIRA conta criada pelo site vira admin supremo.

CREATE DATABASE IF NOT EXISTS helpdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE helpdesk;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  setor VARCHAR(60) NOT NULL,
  tel VARCHAR(30) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  papel ENUM('usuario','n1','n2','n3','admin') NOT NULL DEFAULT 'usuario',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chamados (
  n INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(160) NOT NULL,
  nome VARCHAR(120) NOT NULL,
  setor VARCHAR(60) NOT NULL,
  email VARCHAR(160) NOT NULL,
  tel VARCHAR(30) NOT NULL,
  equip VARCHAR(120) NOT NULL,
  num VARCHAR(60) NOT NULL,
  cat VARCHAR(60) NOT NULL,
  prio ENUM('baixa','media','alta','critica') NOT NULL DEFAULT 'media',
  descricao TEXT NOT NULL,
  status ENUM('aberto','andamento','resolvido') NOT NULL DEFAULT 'aberto',
  nivel ENUM('n1','n2','n3') NOT NULL DEFAULT 'n1',
  atendente VARCHAR(120) NULL,
  atendente_id INT NULL,
  solicitante_id INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (solicitante_id) REFERENCES usuarios(id),
  FOREIGN KEY (atendente_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_nivel (nivel, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historico (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chamado_n INT NOT NULL,
  autor VARCHAR(160) NOT NULL,
  texto TEXT NOT NULL,
  quando DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (chamado_n) REFERENCES chamados(n) ON DELETE CASCADE
) ENGINE=InnoDB;
