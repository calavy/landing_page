<?php
declare(strict_types=1);

class ContentRepository
{
    public function __construct(private PDO $pdo) {}

    public function getSettings(): array
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public function saveSettings(array $data): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($data as $key => $value) {
            $stmt->execute(['k' => $key, 'v' => $value]);
        }
    }

    public function getNavItems(): array
    {
        return $this->pdo->query(
            'SELECT * FROM nav_items WHERE is_active = 1 ORDER BY sort_order ASC'
        )->fetchAll();
    }

    public function allNavItems(): array
    {
        return $this->pdo->query('SELECT * FROM nav_items ORDER BY sort_order ASC')->fetchAll();
    }

    public function saveNavItem(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE nav_items SET label=:label, url_hash=:url_hash, sort_order=:sort_order, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO nav_items (label, url_hash, sort_order, is_active) VALUES (:label, :url_hash, :sort_order, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteNavItem(int $id): void
    {
        $this->pdo->prepare('DELETE FROM nav_items WHERE id = ?')->execute([$id]);
    }

    public function getPrograms(): array
    {
        return $this->pdo->query(
            'SELECT * FROM programs WHERE is_active = 1 ORDER BY sort_order ASC'
        )->fetchAll();
    }

    public function allPrograms(): array
    {
        return $this->pdo->query('SELECT * FROM programs ORDER BY sort_order ASC')->fetchAll();
    }

    public function saveProgram(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE programs SET title=:title, description=:description, icon_class=:icon_class, sort_order=:sort_order, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO programs (title, description, icon_class, sort_order, is_active) VALUES (:title, :description, :icon_class, :sort_order, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteProgram(int $id): void
    {
        $this->pdo->prepare('DELETE FROM programs WHERE id = ?')->execute([$id]);
    }

    public function getStats(): array
    {
        return $this->pdo->query(
            'SELECT * FROM stats WHERE is_active = 1 ORDER BY sort_order ASC'
        )->fetchAll();
    }

    public function allStats(): array
    {
        return $this->pdo->query('SELECT * FROM stats ORDER BY sort_order ASC')->fetchAll();
    }

    public function saveStat(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE stats SET value_text=:value_text, label=:label, sort_order=:sort_order, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO stats (value_text, label, sort_order, is_active) VALUES (:value_text, :label, :sort_order, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteStat(int $id): void
    {
        $this->pdo->prepare('DELETE FROM stats WHERE id = ?')->execute([$id]);
    }

    public function getTestimonials(): array
    {
        return $this->pdo->query(
            'SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC'
        )->fetchAll();
    }

    public function allTestimonials(): array
    {
        return $this->pdo->query('SELECT * FROM testimonials ORDER BY sort_order ASC')->fetchAll();
    }

    public function saveTestimonial(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE testimonials SET name=:name, role_label=:role_label, quote_text=:quote_text, avatar=:avatar, sort_order=:sort_order, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO testimonials (name, role_label, quote_text, avatar, sort_order, is_active) VALUES (:name, :role_label, :quote_text, :avatar, :sort_order, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteTestimonial(int $id): void
    {
        $row = $this->pdo->prepare('SELECT avatar FROM testimonials WHERE id = ?');
        $row->execute([$id]);
        $avatar = $row->fetchColumn();
        delete_upload($avatar ?: null);
        $this->pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
    }

    public function ensureGalleryTypes(): void
    {
        $this->pdo->exec(
            "ALTER TABLE gallery MODIFY gallery_type ENUM('prestasi','daily','fasilitas','penerimaan') NOT NULL"
        );
    }

    public function getGallery(string $type): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM gallery WHERE gallery_type = :t AND is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['t' => $type]);
        return $stmt->fetchAll() ?: [];
    }

    /** Foto kegiatan dan fasilitas untuk halaman penerimaan. */
    public function getGalleryPenerimaan(): array
    {
        $this->ensureGalleryTypes();
        return $this->getGallery('penerimaan');
    }

    public function allGallery(string $type): array
    {
        if ($type === 'penerimaan') {
            $this->ensureGalleryTypes();
        }
        $stmt = $this->pdo->prepare(
            'SELECT * FROM gallery WHERE gallery_type = :t ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['t' => $type]);
        return $stmt->fetchAll() ?: [];
    }

    public function saveGallery(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE gallery SET gallery_type=:gallery_type, title=:title, image_path=:image_path, sort_order=:sort_order, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO gallery (gallery_type, title, image_path, sort_order, is_active) VALUES (:gallery_type, :title, :image_path, :sort_order, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteGallery(int $id): void
    {
        $row = $this->pdo->prepare('SELECT image_path FROM gallery WHERE id = ?');
        $row->execute([$id]);
        $img = $row->fetchColumn();
        delete_upload($img ?: null);
        $this->pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]);
    }

    public function getArticles(int $limit = 3): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM articles WHERE is_active = 1 ORDER BY published_at DESC, id DESC LIMIT :lim'
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function allArticles(): array
    {
        return $this->pdo->query(
            'SELECT * FROM articles ORDER BY published_at DESC, id DESC'
        )->fetchAll();
    }

    public function saveArticle(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE articles SET title=:title, excerpt=:excerpt, category=:category, image_path=:image_path, link_url=:link_url, published_at=:published_at, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO articles (title, excerpt, category, image_path, link_url, published_at, is_active) VALUES (:title, :excerpt, :category, :image_path, :link_url, :published_at, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteArticle(int $id): void
    {
        $row = $this->pdo->prepare('SELECT image_path FROM articles WHERE id = ?');
        $row->execute([$id]);
        $img = $row->fetchColumn();
        delete_upload($img ?: null);
        $this->pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
    }

    public function getFooterLinks(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM footer_links
             WHERE is_active = 1
               AND url NOT IN ('tamu.php', 'undangan-portal.php')
             ORDER BY sort_order ASC"
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function allFooterLinks(): array
    {
        return $this->pdo->query('SELECT * FROM footer_links ORDER BY sort_order ASC')->fetchAll();
    }

    /** Tombol Buku Tamu & Undangan di landing page (default: tersembunyi). */
    public function getLandingAppButtons(): array
    {
        $s = $this->getSettings();
        $buttons = [];

        if (($s['show_buku_tamu'] ?? '0') === '1') {
            $buttons[] = [
                'key'   => 'buku_tamu',
                'label' => trim($s['buku_tamu_button_text'] ?? '') ?: 'Buku Tamu Digital',
                'url'   => 'tamu.php',
                'icon'  => 'bi-journal-check',
                'desc'  => trim($s['buku_tamu_desc'] ?? '') ?: 'Isi buku tamu digital untuk tamu pesantren.',
            ];
        }

        if (($s['show_undangan'] ?? '0') === '1') {
            $buttons[] = [
                'key'   => 'undangan',
                'label' => trim($s['undangan_button_text'] ?? '') ?: 'Undangan Digital',
                'url'   => 'undangan-portal.php',
                'icon'  => 'bi-envelope-heart',
                'desc'  => trim($s['undangan_desc'] ?? '') ?: 'Undangan digital acara haflah dan kegiatan pesantren.',
            ];
        }

        return $buttons;
    }

    public function isLandingAppVisible(string $app): bool
    {
        $s = $this->getSettings();
        $key = $app === 'undangan' ? 'show_undangan' : 'show_buku_tamu';

        return ($s[$key] ?? '0') === '1';
    }

    public function saveFooterLink(array $data, ?int $id = null): void
    {
        if ($id) {
            $sql = 'UPDATE footer_links SET label=:label, url=:url, sort_order=:sort_order, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
        } else {
            $sql = 'INSERT INTO footer_links (label, url, sort_order, is_active) VALUES (:label, :url, :sort_order, :is_active)';
        }
        $this->pdo->prepare($sql)->execute($data);
    }

    public function deleteFooterLink(int $id): void
    {
        $this->pdo->prepare('DELETE FROM footer_links WHERE id = ?')->execute([$id]);
    }

    public function getAdminByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function ensurePsbTables(): void
    {
        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS psb_minat (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nama_wali VARCHAR(150) NOT NULL,
                no_wa VARCHAR(40) NOT NULL,
                nama_santri VARCHAR(150) NOT NULL,
                umur INT NULL,
                alamat TEXT NULL,
                jenjang VARCHAR(80) NOT NULL DEFAULT \'\',
                catatan TEXT NULL,
                status VARCHAR(20) NOT NULL DEFAULT \'daftar\',
                diterima_at TIMESTAMP NULL DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ');
        $cols = $this->pdo->query('SHOW COLUMNS FROM psb_minat')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if (!in_array('umur', $cols, true)) {
            $this->pdo->exec('ALTER TABLE psb_minat ADD COLUMN umur INT NULL AFTER nama_santri');
        }
        if (!in_array('alamat', $cols, true)) {
            $this->pdo->exec('ALTER TABLE psb_minat ADD COLUMN alamat TEXT NULL AFTER umur');
        }
        if (!in_array('status', $cols, true)) {
            $this->pdo->exec("ALTER TABLE psb_minat ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'daftar' AFTER catatan");
        }
        if (!in_array('diterima_at', $cols, true)) {
            $this->pdo->exec('ALTER TABLE psb_minat ADD COLUMN diterima_at TIMESTAMP NULL DEFAULT NULL AFTER status');
        }
        if (!in_array('dokumen', $cols, true)) {
            $this->pdo->exec('ALTER TABLE psb_minat ADD COLUMN dokumen TEXT NULL AFTER catatan');
        }
    }

    /** @param array{nama_wali:string,no_wa:string,nama_santri:string,umur:?int,alamat:string,jenjang:string,catatan:?string,dokumen?:?string} $data */
    public function savePsbMinat(array $data): int
    {
        $this->ensurePsbTables();
        $this->pdo->prepare('
            INSERT INTO psb_minat (nama_wali, no_wa, nama_santri, umur, alamat, jenjang, catatan, dokumen)
            VALUES (:nama_wali, :no_wa, :nama_santri, :umur, :alamat, :jenjang, :catatan, :dokumen)
        ')->execute([
            'nama_wali' => $data['nama_wali'],
            'no_wa' => $data['no_wa'],
            'nama_santri' => $data['nama_santri'],
            'umur' => $data['umur'],
            'alamat' => $data['alamat'],
            'jenjang' => $data['jenjang'],
            'catatan' => $data['catatan'],
            'dokumen' => $data['dokumen'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updatePsbMinatDokumen(int $id, ?string $dokumen): void
    {
        $this->ensurePsbTables();
        $this->pdo->prepare('UPDATE psb_minat SET dokumen = ? WHERE id = ?')->execute([$dokumen, $id]);
    }

    /** @return array<string, mixed>|null */
    public function getPsbMinat(int $id): ?array
    {
        $this->ensurePsbTables();
        $stmt = $this->pdo->prepare('SELECT * FROM psb_minat WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function listPsbMinat(): array
    {
        $this->ensurePsbTables();
        return $this->pdo->query('SELECT * FROM psb_minat ORDER BY id DESC')->fetchAll() ?: [];
    }

    public function deletePsbMinat(int $id): void
    {
        $this->ensurePsbTables();
        $row = $this->getPsbMinat($id);
        psb_formulir_delete_saved_docs($id, isset($row['dokumen']) ? (string) $row['dokumen'] : null);
        $this->pdo->prepare('DELETE FROM psb_minat WHERE id = ?')->execute([$id]);
    }

    public function setPsbMinatStatus(int $id, string $status): void
    {
        $this->ensurePsbTables();
        if ($status === 'diterima') {
            $this->pdo->prepare("UPDATE psb_minat SET status = 'diterima', diterima_at = NOW() WHERE id = ?")->execute([$id]);
            return;
        }
        $this->pdo->prepare("UPDATE psb_minat SET status = 'daftar', diterima_at = NULL WHERE id = ?")->execute([$id]);
    }

    /** @return list<array<string, mixed>> */
    public function listPsbMinatDiterima(): array
    {
        $this->ensurePsbTables();
        return $this->pdo->query("SELECT * FROM psb_minat WHERE status = 'diterima' ORDER BY diterima_at DESC, id DESC")->fetchAll() ?: [];
    }

    public function ensureTwibbonFrameTable(): void
    {
        $this->pdo->exec('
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ');
        $this->pdo->exec("
            INSERT INTO twibbon_frames (campaign_id, frame_path, sort_order)
            SELECT c.id, c.frame_path, 0
            FROM twibbon_campaigns c
            WHERE c.frame_path <> ''
              AND NOT EXISTS (
                  SELECT 1 FROM twibbon_frames f WHERE f.campaign_id = c.id
              )
        ");
    }

    /** @return list<array<string, mixed>> */
    public function allTwibbonCampaigns(): array
    {
        $this->ensureTwibbonFrameTable();
        $rows = $this->pdo->query('SELECT * FROM twibbon_campaigns ORDER BY id DESC')->fetchAll() ?: [];
        foreach ($rows as &$row) {
            $row['frames'] = $this->getTwibbonFrames((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public function getTwibbonFrames(int $campaignId): array
    {
        $this->ensureTwibbonFrameTable();
        $stmt = $this->pdo->prepare(
            'SELECT * FROM twibbon_frames WHERE campaign_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$campaignId]);
        return $stmt->fetchAll() ?: [];
    }

    public function getTwibbonFrameById(int $id): ?array
    {
        $this->ensureTwibbonFrameTable();
        $stmt = $this->pdo->prepare('SELECT * FROM twibbon_frames WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @param list<string> $paths */
    public function addTwibbonFrames(int $campaignId, array $paths): void
    {
        $this->ensureTwibbonFrameTable();
        $stmt = $this->pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM twibbon_frames WHERE campaign_id = ?');
        $stmt->execute([$campaignId]);
        $order = (int) $stmt->fetchColumn() + 1;
        $existing = [];
        foreach ($this->getTwibbonFrames($campaignId) as $frame) {
            $existing[(string) $frame['frame_path']] = true;
        }
        $insert = $this->pdo->prepare(
            'INSERT INTO twibbon_frames (campaign_id, frame_path, sort_order) VALUES (?, ?, ?)'
        );
        foreach ($paths as $path) {
            if (isset($existing[$path])) {
                continue;
            }
            $insert->execute([$campaignId, $path, $order]);
            $existing[$path] = true;
            $order++;
        }
        $this->syncTwibbonPrimaryFrame($campaignId);
    }

    public function deleteTwibbonFrame(int $frameId): void
    {
        $frame = $this->getTwibbonFrameById($frameId);
        if (!$frame) {
            throw new RuntimeException('Tema tidak ditemukan.');
        }
        $campaignId = (int) $frame['campaign_id'];
        $frames = $this->getTwibbonFrames($campaignId);
        if (count($frames) <= 1) {
            throw new RuntimeException('Tema terakhir tidak bisa dihapus.');
        }
        delete_twibbon_frame($frame['frame_path'] ?? null);
        $this->pdo->prepare('DELETE FROM twibbon_frames WHERE id = ?')->execute([$frameId]);
        $this->syncTwibbonPrimaryFrame($campaignId);
    }

    public function syncTwibbonPrimaryFrame(int $campaignId): void
    {
        $frames = $this->getTwibbonFrames($campaignId);
        if (!$frames) {
            return;
        }
        $this->pdo->prepare('UPDATE twibbon_campaigns SET frame_path = ? WHERE id = ?')
            ->execute([(string) $frames[0]['frame_path'], $campaignId]);
    }

    public function getTwibbonBySlug(string $slug, bool $activeOnly = true): ?array
    {
        $this->ensureTwibbonFrameTable();
        $sql = 'SELECT * FROM twibbon_campaigns WHERE slug = ?';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['frames'] = $this->getTwibbonFrames((int) $row['id']);
        if (!$row['frames'] && !empty($row['frame_path'])) {
            $row['frames'] = [[
                'id' => 0,
                'campaign_id' => (int) $row['id'],
                'frame_path' => $row['frame_path'],
                'sort_order' => 0,
            ]];
        }
        return $row;
    }

    public function getTwibbonById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM twibbon_campaigns WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function twibbonSlugExists(string $slug, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            $stmt = $this->pdo->prepare('SELECT id FROM twibbon_campaigns WHERE slug = ? AND id != ? LIMIT 1');
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT id FROM twibbon_campaigns WHERE slug = ? LIMIT 1');
            $stmt->execute([$slug]);
        }
        return (bool) $stmt->fetch();
    }

    /** @param array{slug:string,title:string,description:?string,frame_path:string,caption_template:?string,is_active:int} $data */
    public function saveTwibbonCampaign(array $data, ?int $id = null): int
    {
        $this->ensureTwibbonFrameTable();
        if ($id) {
            $sql = 'UPDATE twibbon_campaigns SET slug=:slug, title=:title, description=:description, frame_path=:frame_path, caption_template=:caption_template, is_active=:is_active WHERE id=:id';
            $data['id'] = $id;
            $this->pdo->prepare($sql)->execute($data);
            return $id;
        }
        $sql = 'INSERT INTO twibbon_campaigns (slug, title, description, frame_path, caption_template, is_active) VALUES (:slug, :title, :description, :frame_path, :caption_template, :is_active)';
        $this->pdo->prepare($sql)->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function toggleTwibbonCampaign(int $id): void
    {
        $this->pdo->prepare('UPDATE twibbon_campaigns SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]);
    }

    public function deleteTwibbonCampaign(int $id): void
    {
        $this->ensureTwibbonFrameTable();
        $frames = $this->getTwibbonFrames($id);
        $row = $this->getTwibbonById($id);
        $paths = [];
        foreach ($frames as $frame) {
            $paths[] = (string) ($frame['frame_path'] ?? '');
        }
        if ($row && !empty($row['frame_path'])) {
            $paths[] = (string) $row['frame_path'];
        }
        foreach (array_unique($paths) as $path) {
            delete_twibbon_frame($path);
        }
        $this->pdo->prepare('DELETE FROM twibbon_frames WHERE campaign_id = ?')->execute([$id]);
        $this->pdo->prepare('DELETE FROM twibbon_campaigns WHERE id = ?')->execute([$id]);
    }
}
