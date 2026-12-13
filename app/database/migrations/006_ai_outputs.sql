CREATE TABLE IF NOT EXISTS ai_outputs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  type VARCHAR(80) NOT NULL,
  record_type VARCHAR(80) NOT NULL,
  record_id INT UNSIGNED NULL,
  prompt_hash VARCHAR(64) NOT NULL,
  response TEXT NOT NULL,
  model VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_ai_output_lookup (type, record_type, record_id, created_at)
) ENGINE=InnoDB;
