-- =====================================================
-- FALA CHEF - Banco de dados MySQL
-- Como usar: importe este arquivo no phpMyAdmin (aba
-- "Importar") ou rode:  mysql -u root -p < bd.sql
-- =====================================================

CREATE DATABASE IF NOT EXISTS falachef
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE falachef;

-- Recria as tabelas do zero (cuidado: apaga os dados existentes)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS receitas;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS chefs;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- Usuários (login e cadastro)
-- -----------------------------------------------------
CREATE TABLE usuarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario     VARCHAR(50)  NOT NULL,
  email       VARCHAR(120) NOT NULL,
  senha       VARCHAR(255) NOT NULL,           -- hash gerado por password_hash()
  criado_em   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_usuario (usuario),
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Chefs
-- -----------------------------------------------------
CREATE TABLE chefs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(80)  NOT NULL,
  primeiro_nome VARCHAR(80)  NOT NULL,
  sobrenome     VARCHAR(80)  NOT NULL DEFAULT '',
  genero        ENUM('Masculino','Feminino','Outro') NOT NULL,
  pais          VARCHAR(60)  NOT NULL,
  descricao     VARCHAR(400) NOT NULL,
  imagem        VARCHAR(255) NOT NULL,
  criado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chefs_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Categorias das receitas
-- -----------------------------------------------------
CREATE TABLE categorias (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome  VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Receitas
-- -----------------------------------------------------
CREATE TABLE receitas (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo        VARCHAR(120) NOT NULL,
  chef_id       INT UNSIGNED NOT NULL,
  categoria_id  INT UNSIGNED NOT NULL,
  usuario_id    INT UNSIGNED NULL,               -- quem postou (NULL = receita do sistema)
  descricao     VARCHAR(250) NOT NULL,
  ingredientes  TEXT         NOT NULL,
  modo_preparo  TEXT         NOT NULL,
  imagem        VARCHAR(255) NOT NULL,
  criado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_receitas_chef (chef_id),
  KEY idx_receitas_categoria (categoria_id),
  KEY idx_receitas_titulo (titulo),
  CONSTRAINT fk_receitas_chef
    FOREIGN KEY (chef_id) REFERENCES chefs (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_receitas_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_receitas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DADOS INICIAIS (os mesmos que estavam nos JSON)
-- =====================================================

-- Login padrão: usuário "chef" / senha "123"
INSERT INTO usuarios (id, usuario, email, senha) VALUES
(1, 'chef', 'chef@falachef.com', '$2y$12$tEuM05/71CctVDf5wk7lqOM6HQD6Rfx3A6ixacX.EJP6d3PwuUbh2');

INSERT INTO categorias (id, nome) VALUES
(1, 'Em alta'),
(2, 'Sobremesas'),
(3, 'Salgados'),
(4, 'Rapido'),
(5, 'Premiados'),
(6, 'Postados recentemente'),
(7, 'Ingredientes');

INSERT INTO chefs (id, nome, primeiro_nome, sobrenome, genero, pais, descricao, imagem) VALUES
(1, 'Henrique Fogaça', 'Henrique', 'Fogaça', 'Masculino', 'Brasil',
 'Chef brasileiro conhecido pela gastronomia contemporânea e autoral.', 'IMG/henrique-fogaca.png'),
(2, 'Érick Jacquin', 'Érick', 'Jacquin', 'Masculino', 'França',
 'Chef francês radicado no Brasil, referência na alta gastronomia francesa.', 'IMG/erick-jacquin.png'),
(3, 'Alex Atala', 'Alex', 'Atala', 'Masculino', 'Brasil',
 'Chef renomado pela valorização dos ingredientes nativos brasileiros.', 'IMG/alex-atala.png'),
(4, 'Helena Rizzo', 'Helena', 'Rizzo', 'Feminino', 'Brasil',
 'Chef premiada internacionalmente pela culinária criativa e afetiva.', 'IMG/helena-rizzo.png');

INSERT INTO receitas (id, titulo, chef_id, categoria_id, usuario_id, descricao, ingredientes, modo_preparo, imagem) VALUES
(1, 'Sandwich com maionese Salsaretti', 1, 1, NULL,
 'Sanduíche artesanal preparado pelo Chef Henrique Fogaça.',
 'Pão artesanal, maionese Salsaretti, carne grelhada, queijo, folhas frescas',
 'Grelhe a carne no ponto desejado, monte no pão tostado com maionese Salsaretti e sirva.',
 'IMG/henrique-fogaca.png'),
(2, 'Petit Gâteau Clássico', 2, 2, NULL,
 'Bolinho quente de chocolate com interior cremoso.',
 'Chocolate meio amargo, manteiga, ovos, açúcar, farinha de trigo',
 'Derreta o chocolate com a manteiga, misture os ovos e o açúcar, incorpore a farinha e asse por 8 minutos.',
 'IMG/erick-jacquin.png');
