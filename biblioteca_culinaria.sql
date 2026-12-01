
-- Criação da tabela USUARIOS
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL
);

-- Criação da tabela CHEFS
CREATE TABLE chefs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    especialidade VARCHAR(100),
    descricao TEXT,
    imagem VARCHAR(255)
);

-- Criação da tabela RECEITAS (com relacionamento 1:N com CHEFS)
CREATE TABLE receitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chef_id INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    ingredientes TEXT NOT NULL,
    modo_preparo TEXT NOT NULL,
    categoria VARCHAR(100),
    link_video VARCHAR(255),
    imagem VARCHAR(255),
    CONSTRAINT fk_receitas_chef 
        FOREIGN KEY (chef_id) REFERENCES chefs(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

INSERT INTO usuarios (usuario, senha_hash) 
VALUES ('admin', 'Taylorswift123');

ALTER TABLE chefs ADD COLUMN data_cadastro DATE DEFAULT (CURRENT_DATE);


INSERT INTO chefs (id, nome, especialidade, descricao, imagem, data_cadastro) VALUES
(1, 'Clara Nunes', 'Cozinha brasileira', 'Especialista em pratos típicos e ingredientes regionais brasileiros.', NULL, '2026-08-12'),
(2, 'Rafael Costa', 'Confeitaria', 'Focado em bolos clássicos, tortas e sobremesas artesanais.', NULL, '2026-08-15'),
(3, 'Lia Martins', 'Cozinha mediterrânea', 'Culinária fresca, leve e rica em azeites, ervas e vegetais.', NULL, '2026-09-02'),
(4, 'André Lima', 'Panificação', 'Especialista em fermentação natural e pães rústicos.', NULL, '2026-09-18');

INSERT INTO receitas (chef_id, titulo, ingredientes, modo_preparo, categoria, link_video, imagem) VALUES 

(1, 'Risoto de cogumelos', 'Arroz arbóreo, cogumelos frescos, caldo de legumes, parmesão', 'Refogue os cogumelos, adicione o arroz e vá regando com caldo até dar ponto.', 'Prato principal', 'https://youtube.com', 'img/risoto_cogumelo.jpg'), 

(2, 'Bolo de cenoura', 'Cenoura, ovos, óleo, açúcar, farinha de trigo, fermento, chocolate', 'Bata os líquidos no liquidificador, misture os secos e asse por 40 minutos.', 'Sobremesa', 'https://youtube.com', 'img/bolo_cenoura.jpg'), 

(3, 'Salada mediterrânea', 'Tomate cereja, pepino, azeitona preta, queijo feta, azeite', 'Corte os vegetais em cubos, misture tudo e tempere com azeite e ervas.', 'Entrada', 'https://youtube.com', 'img/salada_mediterranea.jpg'), 

(4, 'Pão de fermentação natural', 'Farinha de trigo, água, levain, sal', 'Misture, faça dobras a cada 30 min, deixe fermentar e asse em panela de ferro.', 'Panificação', 'https://youtube.com', 'img/pao_fermentação_natural.jpg'), 

(1, 'Moqueca de banana', 'Banana-da-terra, leite de coco, azeite de dendê, pimentões, coentro', 'Refogue os temperos, adicione as bananas em rodelas e cozinhe no leite de coco.', 'Prato principal', 'https://youtube.com', 'img/moqueca_banana.jpg'),

(2, 'Torta de limão', 'Biscoito maisena, manteiga, leite condensado, creme de leite, limão', 'Faça a base de biscoito, cubra com a mousse de limão e leve para gelar.', 'Sobremesa', NULL, 'img/torta_limão.jpg'), 

(3, 'Bruschetta de tomate', 'Pão italiano, tomate maduro, alho, manjericão, azeite', 'Toste o pão, esfregue alho e cubra com o tomate temperado.', 'Entrada', 'https://youtube.com', 'img/bruschetta_tomate.jpg'), 

(4, 'Focaccia de alecrim', 'Farinha, água, fermento biológico, azeite extravirgem, alecrim, sal grosso', 'Deixe a massa crescer na assadeira, faça furos com os dedos e finalize com alecrim.', 'Panificação', NULL, 'img/focaccia_alecrim.jpg');