-- Esquema para PostgreSQL
CREATE TABLE IF NOT EXISTS metas (
  id SERIAL PRIMARY KEY,
  nome TEXT NOT NULL,
  tipo TEXT NOT NULL,
  periodo_dias INT NOT NULL,
  data_cadastro TIMESTAMP NOT NULL,
  dias_restantes_ano INT NOT NULL
);

CREATE TABLE IF NOT EXISTS dias (
  id SERIAL PRIMARY KEY,
  meta_id INT NOT NULL REFERENCES metas(id) ON DELETE CASCADE,
  dia INT NOT NULL,
  status BOOLEAN NOT NULL DEFAULT false
);
