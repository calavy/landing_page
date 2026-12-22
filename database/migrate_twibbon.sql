CREATE TABLE IF NOT EXISTS twibbon_campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    frame_path VARCHAR(500) NOT NULL,
    caption_template TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS twibbon_frames (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    frame_path VARCHAR(500) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_twibbon_frames_campaign (campaign_id),
    CONSTRAINT fk_twibbon_frames_campaign
        FOREIGN KEY (campaign_id) REFERENCES twibbon_campaigns(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO twibbon_frames (campaign_id, frame_path, sort_order)
SELECT c.id, c.frame_path, 0
FROM twibbon_campaigns c
WHERE c.frame_path <> ''
  AND NOT EXISTS (
      SELECT 1 FROM twibbon_frames f WHERE f.campaign_id = c.id
  );
