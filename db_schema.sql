-- ============================================================
-- CodeConnect Evolution — Schema Completo
-- Banco: copiatwiterrs | Engine: InnoDB | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS copiatwiterrs
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE copiatwiterrs;

-- ============================================================
-- 1. USUARIOS (expandido)
-- ============================================================
DROP TABLE IF EXISTS post_hashtags;
DROP TABLE IF EXISTS hashtags;
DROP TABLE IF EXISTS bookmarks;
DROP TABLE IF EXISTS mensagens;
DROP TABLE IF EXISTS notificacoes;
DROP TABLE IF EXISTS comentarios;
DROP TABLE IF EXISTS curtidas;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS usuarios_seguidores;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE usuarios (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    usuario VARCHAR(50) NOT NULL,
    nome_exibicao VARCHAR(100) DEFAULT NULL,
    email VARCHAR(100) NOT NULL,
    senha VARCHAR(255) NOT NULL,
    bio TEXT DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT 'default_avatar.png',
    banner_perfil VARCHAR(255) DEFAULT 'default_banner.jpg',
    website VARCHAR(255) DEFAULT NULL,
    localizacao VARCHAR(100) DEFAULT NULL,
    verificado TINYINT(1) NOT NULL DEFAULT 0,
    privado TINYINT(1) NOT NULL DEFAULT 0,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso DATETIME DEFAULT NULL,
    UNIQUE KEY uk_usuario (usuario),
    UNIQUE KEY uk_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. POSTS (substitui tweet)
-- ============================================================
CREATE TABLE posts (
    id_post INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    conteudo TEXT NOT NULL,
    imagem_url VARCHAR(255) DEFAULT NULL,
    tipo ENUM('post','repost','reply') NOT NULL DEFAULT 'post',
    id_post_original INT DEFAULT NULL,
    qtd_curtidas INT NOT NULL DEFAULT 0,
    qtd_comentarios INT NOT NULL DEFAULT 0,
    qtd_reposts INT NOT NULL DEFAULT 0,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_posts_usuario (id_usuario),
    INDEX idx_posts_tipo (tipo),
    INDEX idx_posts_data (data_criacao),
    INDEX idx_posts_original (id_post_original),
    CONSTRAINT fk_posts_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_posts_original
        FOREIGN KEY (id_post_original) REFERENCES posts(id_post)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. CURTIDAS
-- ============================================================
CREATE TABLE curtidas (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_post INT NOT NULL,
    data_curtida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_curtida (id_usuario, id_post),
    INDEX idx_curtidas_post (id_post),
    CONSTRAINT fk_curtidas_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_curtidas_post
        FOREIGN KEY (id_post) REFERENCES posts(id_post)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. COMENTARIOS
-- ============================================================
CREATE TABLE comentarios (
    id_comentario INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_post INT NOT NULL,
    id_usuario INT NOT NULL,
    conteudo TEXT NOT NULL,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comentarios_post (id_post),
    INDEX idx_comentarios_usuario (id_usuario),
    CONSTRAINT fk_comentarios_post
        FOREIGN KEY (id_post) REFERENCES posts(id_post)
        ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. SEGUIDORES
-- ============================================================
CREATE TABLE usuarios_seguidores (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    seguindo_id_usuario INT NOT NULL,
    data_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_seguidor (id_usuario, seguindo_id_usuario),
    INDEX idx_seguindo (seguindo_id_usuario),
    CONSTRAINT fk_seg_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_seg_seguindo
        FOREIGN KEY (seguindo_id_usuario) REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. NOTIFICACOES
-- ============================================================
CREATE TABLE notificacoes (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_usuario_destino INT NOT NULL,
    id_usuario_origem INT NOT NULL,
    tipo ENUM('curtida','comentario','repost','seguiu','mencao') NOT NULL,
    id_post INT DEFAULT NULL,
    lida TINYINT(1) NOT NULL DEFAULT 0,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_destino (id_usuario_destino, lida, data_criacao),
    INDEX idx_notif_origem (id_usuario_origem),
    CONSTRAINT fk_notif_destino
        FOREIGN KEY (id_usuario_destino) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_notif_origem
        FOREIGN KEY (id_usuario_origem) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_notif_post
        FOREIGN KEY (id_post) REFERENCES posts(id_post)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. HASHTAGS
-- ============================================================
CREATE TABLE hashtags (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    qtd_uso INT NOT NULL DEFAULT 0,
    data_criacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_hashtag_nome (nome),
    INDEX idx_hashtag_uso (qtd_uso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. POST_HASHTAGS (pivot)
-- ============================================================
CREATE TABLE post_hashtags (
    id_post INT NOT NULL,
    id_hashtag INT NOT NULL,
    PRIMARY KEY (id_post, id_hashtag),
    CONSTRAINT fk_ph_post
        FOREIGN KEY (id_post) REFERENCES posts(id_post)
        ON DELETE CASCADE,
    CONSTRAINT fk_ph_hashtag
        FOREIGN KEY (id_hashtag) REFERENCES hashtags(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. MENSAGENS DIRETAS
-- ============================================================
CREATE TABLE mensagens (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_remetente INT NOT NULL,
    id_destinatario INT NOT NULL,
    conteudo TEXT NOT NULL,
    lida TINYINT(1) NOT NULL DEFAULT 0,
    data_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_msg_conversa (id_remetente, id_destinatario, data_envio),
    INDEX idx_msg_dest (id_destinatario, lida),
    CONSTRAINT fk_msg_remetente
        FOREIGN KEY (id_remetente) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_msg_destinatario
        FOREIGN KEY (id_destinatario) REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. BOOKMARKS (Salvos)
-- ============================================================
CREATE TABLE bookmarks (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_post INT NOT NULL,
    data_salvo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_bookmark (id_usuario, id_post),
    INDEX idx_bookmark_post (id_post),
    CONSTRAINT fk_bk_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_bk_post
        FOREIGN KEY (id_post) REFERENCES posts(id_post)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
