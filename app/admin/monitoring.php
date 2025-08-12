<?php
// app/admin/monitoring.php
// Rekap Monitoring Magang (PHP native, PDO)

if (!function_exists('monitoring_build_where')) {
    /**
     * Bangun klausa WHERE + params dari filter monitoring.
     * filters:
     *  - search (nama/nim mahasiswa)
     *  - prodi_id
     *  - magang_id
     *  - pembimbing_id
     *  - date_start (YYYY-MM-DD)  -> filter ke g.tanggal_mulai >= date_start
     *  - date_end   (YYYY-MM-DD)  -> filter ke g.tanggal_selesai <= date_end
     */
    function monitoring_build_where(array $filters, array &$params): string {
        $w = ['1=1'];

        if (!empty($filters['search'])) {
            $w[] = '(m.nama LIKE :kw OR m.nim LIKE :kw)';
            $params[':kw'] = '%' . trim($filters['search']) . '%';
        }
        if (!empty($filters['prodi_id'])) {
            $w[] = 'm.prodi_id = :prodi_id';
            $params[':prodi_id'] = (int)$filters['prodi_id'];
        }
        if (!empty($filters['magang_id'])) {
            $w[] = 'm.magang_id = :magang_id';
            $params[':magang_id'] = (int)$filters['magang_id'];
        }
        if (!empty($filters['pembimbing_id'])) {
            $w[] = 'm.pembimbing_id = :pembimbing_id';
            $params[':pembimbing_id'] = (int)$filters['pembimbing_id'];
        }
        if (!empty($filters['date_start'])) {
            // perhatikan: ini akan hanya mengembalikan yang punya magang (karena filter di kolom g.*)
            $w[] = 'g.tanggal_mulai >= :date_start';
            $params[':date_start'] = $filters['date_start'];
        }
        if (!empty($filters['date_end'])) {
            $w[] = 'g.tanggal_selesai <= :date_end';
            $params[':date_end'] = $filters['date_end'];
        }

        return implode(' AND ', $w);
    }
}

if (!function_exists('monitoring_paginate')) {
    /**
     * Paginate rekap monitoring.
     * return:
     *  [
     *    'data'=>[...],
     *    'total'=>int, 'page'=>int, 'per_page'=>int, 'pages'=>int,
     *    'filters'=>array
     *  ]
     */
    function monitoring_paginate(PDO $pdo, array $filters = [], int $page = 1, int $perPage = 10): array {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $params = [];
        // Perlu join ke magang untuk filter tanggal → count juga ikut join agar konsisten
        $where = monitoring_build_where($filters, $params);

        // total (gunakan LEFT JOIN agar konsisten dengan query data)
        $sqlCount = "SELECT COUNT(*) 
                     FROM mahasiswa m
                     LEFT JOIN magang g ON g.id = m.magang_id
                     WHERE $where";
        $st = $pdo->prepare($sqlCount);
        $st->execute($params);
        $total = (int)$st->fetchColumn();

        $pages  = (int)ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        // data
        $sql = "SELECT 
                    m.id, m.user_id, m.prodi_id, m.magang_id, m.pembimbing_id,
                    m.nim, m.nama, m.semester,
                    p.nama AS prodi_nama,
                    g.nama AS magang_nama, g.tanggal_mulai, g.tanggal_selesai,
                    b.nama AS pembimbing_nama, b.gelar_depan, b.gelar_belakang
                FROM mahasiswa m
                LEFT JOIN prodi p        ON p.id = m.prodi_id
                LEFT JOIN magang g       ON g.id = m.magang_id
                LEFT JOIN pembimbing b   ON b.id = m.pembimbing_id
                WHERE $where
                ORDER BY m.nama ASC
                LIMIT :l OFFSET :o";

        $st = $pdo->prepare($sql);
        foreach ($params as $k=>$v) {
            $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $st->bindValue(':l', $perPage, PDO::PARAM_INT);
        $st->bindValue(':o', $offset,  PDO::PARAM_INT);
        $st->execute();

        return [
            'data'     => $st->fetchAll(),
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => max(1, $pages),
            'filters'  => $filters,
        ];
    }
}

if (!function_exists('monitoring_export')) {
    /**
     * Data untuk PDF/Export (tanpa paginate), hormati semua filter.
     */
    function monitoring_export(PDO $pdo, array $filters = []): array {
        $params = [];
        $where  = monitoring_build_where($filters, $params);

        $sql = "SELECT 
                    m.id, m.nim, m.nama, m.semester,
                    p.nama AS prodi_nama,
                    g.nama AS magang_nama, g.tanggal_mulai, g.tanggal_selesai,
                    b.nama AS pembimbing_nama, b.gelar_depan, b.gelar_belakang
                FROM mahasiswa m
                LEFT JOIN prodi p        ON p.id = m.prodi_id
                LEFT JOIN magang g       ON g.id = m.magang_id
                LEFT JOIN pembimbing b   ON b.id = m.pembimbing_id
                WHERE $where
                ORDER BY m.nama ASC";

        $st = $pdo->prepare($sql);
        foreach ($params as $k=>$v) {
            $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $st->execute();
        return $st->fetchAll();
    }
}
