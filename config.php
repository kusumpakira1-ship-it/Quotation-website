<?php
/**
 * Commercial Layer Chicks Vaccination Schedule Manager
 * Configuration and Multi-Batch Database initialization module
 */

date_default_timezone_set('Asia/Kolkata');

define('DATA_DIR', __DIR__ . '/data');
define('DB_FILE', DATA_DIR . '/vaccine.sqlite');

if (!file_exists(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            self::$instance = new PDO('sqlite:' . DB_FILE);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::initDatabase();
        }
        return self::$instance;
    }

    private static function initDatabase(): void {
        $db = self::$instance;

        // Batches table
        $db->exec("CREATE TABLE IF NOT EXISTS batches (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            batch_id TEXT UNIQUE NOT NULL,
            arrival_date TEXT NOT NULL,
            birds_count TEXT DEFAULT '24,000',
            farm_name TEXT DEFAULT 'Commercial Layer Poultry Farm',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // Vaccination items table linked to batch_fk_id
        $db->exec("CREATE TABLE IF NOT EXISTS schedule_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            batch_fk_id INTEGER NOT NULL,
            day_offset INTEGER NOT NULL,
            age_label TEXT NOT NULL,
            vaccine_name TEXT NOT NULL,
            route TEXT DEFAULT '',
            dose TEXT DEFAULT '',
            company_batch TEXT DEFAULT '',
            status TEXT DEFAULT 'Pending',
            executed_date TEXT DEFAULT NULL,
            notes TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (batch_fk_id) REFERENCES batches(id) ON DELETE CASCADE
        )");

        // Seed initial batch (Flock #1) if empty
        $stmt = $db->query("SELECT COUNT(*) FROM batches");
        if ((int)$stmt->fetchColumn() === 0) {
            self::createBatch('Flock #1', date('Y-m-d'), '24,000', 'Commercial Layer Poultry Farm');
        }
    }

    public static function createBatch(string $batchId, string $arrivalDate, string $birdsCount = '24,000', string $farmName = 'Commercial Layer Poultry Farm'): int {
        $db = self::getConnection();

        $stmt = $db->prepare("INSERT INTO batches (batch_id, arrival_date, birds_count, farm_name) VALUES (:batch_id, :arrival_date, :birds_count, :farm_name)");
        $stmt->execute([
            ':batch_id'     => trim($batchId),
            ':arrival_date'  => trim($arrivalDate),
            ':birds_count'   => trim($birdsCount),
            ':farm_name'     => trim($farmName)
        ]);

        $batchFkId = (int)$db->lastInsertId();
        self::seedDefaultScheduleForBatch($batchFkId);
        return $batchFkId;
    }

    public static function seedDefaultScheduleForBatch(int $batchFkId): void {
        $db = self::getConnection();

        // Reference dataset from photo
        $defaultSchedule = [
            ['day_offset' => 0,   'age_label' => '1st day',   'vaccine_name' => 'Chicks Received',       'route' => '-',                                                   'dose' => '-'],
            ['day_offset' => 2,   'age_label' => '3rd day',   'vaccine_name' => 'Mareks (HVT + SB1)',   'route' => 'S/C (Subcutaneous)',                                 'dose' => '0.2 ml'],
            ['day_offset' => 4,   'age_label' => '5th day',   'vaccine_name' => 'ND + IBD KILLED',      'route' => 'S/C (Subcutaneous)',                                 'dose' => '0.2 ml'],
            ['day_offset' => 4,   'age_label' => '5th day',   'vaccine_name' => 'IB + LASOTA',          'route' => 'E/D (Eye Drop)',                                     'dose' => '-'],
            ['day_offset' => 8,   'age_label' => '9th day',   'vaccine_name' => 'DEBEAKING',             'route' => '-',                                                   'dose' => '-'],
            ['day_offset' => 12,  'age_label' => '13th day',  'vaccine_name' => 'IBD + LIVE',           'route' => 'E/D (Eye Drop)',                                     'dose' => '-'],
            ['day_offset' => 17,  'age_label' => '18th day',  'vaccine_name' => 'CAV Live',             'route' => 'S/C (Subcutaneous)',                                 'dose' => '0.2 ml'],
            ['day_offset' => 22,  'age_label' => '23rd day',  'vaccine_name' => 'IBD LIVE II',          'route' => 'E/D (Eye Drop)',                                     'dose' => '-'],
            ['day_offset' => 29,  'age_label' => '30th day',  'vaccine_name' => 'LASOTA + IB',          'route' => 'E/D (Eye Drop)',                                     'dose' => '-'],
            ['day_offset' => 34,  'age_label' => '35th day',  'vaccine_name' => 'CORYZA - 1',           'route' => 'I/M (Intra Muscular) OR S/C (Subcutaneous)',        'dose' => '0.5 ml'],
            ['day_offset' => 41,  'age_label' => '42nd day',  'vaccine_name' => 'FOWL POX - 1',         'route' => 'I/M (Intra Muscular) OR W/W (Wing Web)',             'dose' => '0.2 ml'],
            ['day_offset' => 45,  'age_label' => '46th day',  'vaccine_name' => 'VVND (KILLED - 1)',    'route' => 'I/M (Intra Muscular) OR S/C (Subcutaneous)',        'dose' => '0.5 ml'],
            ['day_offset' => 77,  'age_label' => '12th week', 'vaccine_name' => 'LASOTA + IB',          'route' => 'D/W (Drinking Water)',                               'dose' => '-'],
            ['day_offset' => 84,  'age_label' => '13th week', 'vaccine_name' => 'FOWL POX - II',        'route' => 'I/M (Intra Muscular) OR W/W (Wing Web)',             'dose' => '0.2 ml'],
            ['day_offset' => 91,  'age_label' => '14th week', 'vaccine_name' => 'CORYZA - II',          'route' => 'I/M (Intra Muscular) OR S/C (Subcutaneous)',        'dose' => '0.5 ml'],
            ['day_offset' => 98,  'age_label' => '15th week', 'vaccine_name' => 'DEWORMING',            'route' => 'Feed / Drinking Water',                              'dose' => '-'],
            ['day_offset' => 98,  'age_label' => '15th week', 'vaccine_name' => 'LASOTA + IB',          'route' => 'D/W (Drinking Water)',                               'dose' => '-'],
            ['day_offset' => 105, 'age_label' => '16th week', 'vaccine_name' => 'VVND (KILLED) - II',  'route' => 'I/M (Intra Muscular) OR S/C (Subcutaneous)',        'dose' => '0.5 ml'],
            ['day_offset' => 112, 'age_label' => '17th week', 'vaccine_name' => 'ND KILLED',          'route' => 'I/M (Intra Muscular) OR S/C (Subcutaneous)',        'dose' => '0.5 ml'],
            ['day_offset' => 140, 'age_label' => '21st week', 'vaccine_name' => 'ND KILLED',          'route' => 'I/M (Intra Muscular)',                               'dose' => '0.5 ml']
        ];

        $stmt = $db->prepare("INSERT INTO schedule_items (batch_fk_id, day_offset, age_label, vaccine_name, route, dose, status) 
                              VALUES (:batch_fk_id, :day_offset, :age_label, :vaccine_name, :route, :dose, 'Pending')");

        foreach ($defaultSchedule as $item) {
            $stmt->execute([
                ':batch_fk_id'  => $batchFkId,
                ':day_offset'   => $item['day_offset'],
                ':age_label'    => $item['age_label'],
                ':vaccine_name' => $item['vaccine_name'],
                ':route'        => $item['route'],
                ':dose'         => $item['dose']
            ]);
        }
    }
}
