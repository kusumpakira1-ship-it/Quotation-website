<?php
/**
 * Commercial Layer Chicks Vaccination Schedule Manager
 * RESTful API Handler for Multi-Batch Management & Formatted Dates
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

try {
    $db = Database::getConnection();
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?? $_POST;
    $action = $_GET['action'] ?? $data['action'] ?? 'get_data';

    switch ($action) {
        case 'get_batches':
            $stmt = $db->query("SELECT * FROM batches ORDER BY id DESC");
            $batches = $stmt->fetchAll();
            foreach ($batches as &$b) {
                if (!empty($b['arrival_date'])) {
                    $dt = new DateTime($b['arrival_date']);
                    $b['formatted_arrival_date'] = $dt->format('d M Y');
                }
            }
            echo json_encode(['success' => true, 'batches' => $batches]);
            break;

        case 'get_data':
            $batchParam = $_GET['batch_id'] ?? $data['batch_id'] ?? null;
            $batch = false;

            if ($batchParam !== null && $batchParam !== '') {
                $batchParamStr = (string)$batchParam;
                if (ctype_digit($batchParamStr)) {
                    $stmt = $db->prepare("SELECT * FROM batches WHERE id = :id OR batch_id = :batch_id LIMIT 1");
                    $stmt->execute([':id' => (int)$batchParamStr, ':batch_id' => $batchParamStr]);
                } else {
                    $stmt = $db->prepare("SELECT * FROM batches WHERE batch_id = :batch_id LIMIT 1");
                    $stmt->execute([':batch_id' => $batchParamStr]);
                }
                $batch = $stmt->fetch();
            }

            if (!$batch) {
                $stmt = $db->query("SELECT * FROM batches ORDER BY id ASC LIMIT 1");
                $batch = $stmt->fetch();
            }

            if (!$batch) {
                // If no batch exists at all, create default Flock #1
                $batchId = Database::createBatch('Flock #1', date('Y-m-d'));
                $stmt = $db->prepare("SELECT * FROM batches WHERE id = :id");
                $stmt->execute([':id' => $batchId]);
                $batch = $stmt->fetch();
            }

            $batchFkId = (int)$batch['id'];
            $arrivalDate = new DateTime($batch['arrival_date']);
            $batch['formatted_arrival_date'] = $arrivalDate->format('d M Y');

            $today = new DateTime('today');

            // Fetch schedule items for this active batch
            $itemsStmt = $db->prepare("SELECT * FROM schedule_items WHERE batch_fk_id = :batch_fk_id ORDER BY day_offset ASC, id ASC");
            $itemsStmt->execute([':batch_fk_id' => $batchFkId]);
            $items = $itemsStmt->fetchAll();

            foreach ($items as &$item) {
                $offset = (int)$item['day_offset'];
                $calcDate = clone $arrivalDate;
                $calcDate->modify("+{$offset} days");
                $item['scheduled_date'] = $calcDate->format('Y-m-d');
                $item['formatted_date'] = $calcDate->format('d M Y (D)');

                if (!empty($item['executed_date'])) {
                    $exDt = new DateTime($item['executed_date']);
                    $item['formatted_executed_date'] = $exDt->format('d M Y');
                } else {
                    $item['formatted_executed_date'] = null;
                }

                if ($item['status'] === 'Pending') {
                    if ($calcDate < $today) {
                        $item['timeline_tag'] = 'Overdue';
                    } elseif ($calcDate->format('Y-m-d') === $today->format('Y-m-d')) {
                        $item['timeline_tag'] = 'Today';
                    } else {
                        $item['timeline_tag'] = 'Upcoming';
                    }
                } else {
                    $item['timeline_tag'] = $item['status'];
                }
            }

            // Fetch all batches list for dropdown
            $allBatchesStmt = $db->query("SELECT id, batch_id, arrival_date FROM batches ORDER BY id DESC");
            $batchesList = $allBatchesStmt->fetchAll();
            foreach ($batchesList as &$b) {
                if (!empty($b['arrival_date'])) {
                    $dt = new DateTime($b['arrival_date']);
                    $b['formatted_arrival_date'] = $dt->format('d M Y');
                }
            }

            echo json_encode([
                'success' => true,
                'active_batch' => $batch,
                'batches_list' => $batchesList,
                'items' => $items,
                'server_time' => date('Y-m-d H:i:s')
            ]);
            break;

        case 'create_batch':
            if (empty($data['batch_id'])) {
                echo json_encode(['success' => false, 'message' => 'Batch ID is required']);
                exit;
            }

            $batchName = trim($data['batch_id']);
            $arrivalDate = !empty($data['arrival_date']) ? trim($data['arrival_date']) : date('Y-m-d');
            $birdsCount = !empty($data['birds_count']) ? trim($data['birds_count']) : '24,000';
            $farmName = !empty($data['farm_name']) ? trim($data['farm_name']) : 'Commercial Layer Poultry Farm';

            // Check if batch_id already exists
            $checkStmt = $db->prepare("SELECT COUNT(*) FROM batches WHERE batch_id = :batch_id");
            $checkStmt->execute([':batch_id' => $batchName]);
            if ((int)$checkStmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => "Batch ID '{$batchName}' already exists. Please choose a unique name."]);
                exit;
            }

            $newBatchId = Database::createBatch($batchName, $arrivalDate, $birdsCount, $farmName);
            echo json_encode(['success' => true, 'message' => 'New batch created successfully', 'batch_fk_id' => $newBatchId]);
            break;

        case 'update_batch':
            if (empty($data['batch_fk_id'])) {
                echo json_encode(['success' => false, 'message' => 'Batch ID is required']);
                exit;
            }

            $stmt = $db->prepare("UPDATE batches SET 
                                  batch_id = COALESCE(NULLIF(:batch_id, ''), batch_id),
                                  arrival_date = COALESCE(NULLIF(:arrival_date, ''), arrival_date),
                                  birds_count = COALESCE(NULLIF(:birds_count, ''), birds_count),
                                  farm_name = COALESCE(NULLIF(:farm_name, ''), farm_name)
                                  WHERE id = :id");
            $stmt->execute([
                ':id'           => (int)$data['batch_fk_id'],
                ':batch_id'     => trim($data['batch_id'] ?? ''),
                ':arrival_date' => trim($data['arrival_date'] ?? ''),
                ':birds_count'  => trim($data['birds_count'] ?? ''),
                ':farm_name'    => trim($data['farm_name'] ?? '')
            ]);

            echo json_encode(['success' => true, 'message' => 'Batch details updated']);
            break;

        case 'delete_batch':
            if (empty($data['batch_fk_id'])) {
                echo json_encode(['success' => false, 'message' => 'Batch ID is required']);
                exit;
            }

            $batchFkId = (int)$data['batch_fk_id'];
            $db->prepare("DELETE FROM schedule_items WHERE batch_fk_id = :batch_fk_id")->execute([':batch_fk_id' => $batchFkId]);
            $db->prepare("DELETE FROM batches WHERE id = :id")->execute([':id' => $batchFkId]);

            echo json_encode(['success' => true, 'message' => 'Batch deleted successfully']);
            break;

        case 'add_item':
            if (empty($data['batch_fk_id']) || empty($data['vaccine_name']) || !isset($data['day_offset'])) {
                echo json_encode(['success' => false, 'message' => 'Batch, vaccine name, and day offset are required']);
                exit;
            }

            $dayOffset = (int)$data['day_offset'];
            $ageLabel = trim($data['age_label'] ?? '');
            if ($ageLabel === '') {
                $ageLabel = ($dayOffset + 1) . 'th day';
            }

            $stmt = $db->prepare("INSERT INTO schedule_items (batch_fk_id, day_offset, age_label, vaccine_name, route, dose, company_batch, notes, status) 
                                  VALUES (:batch_fk_id, :day_offset, :age_label, :vaccine_name, :route, :dose, :company_batch, :notes, 'Pending')");
            $stmt->execute([
                ':batch_fk_id'   => (int)$data['batch_fk_id'],
                ':day_offset'    => $dayOffset,
                ':age_label'     => $ageLabel,
                ':vaccine_name'  => trim($data['vaccine_name']),
                ':route'         => trim($data['route'] ?? '-'),
                ':dose'          => trim($data['dose'] ?? '-'),
                ':company_batch' => trim($data['company_batch'] ?? ''),
                ':notes'         => trim($data['notes'] ?? '')
            ]);

            echo json_encode(['success' => true, 'message' => 'New vaccine item added', 'id' => $db->lastInsertId()]);
            break;

        case 'update_item':
            if (empty($data['id'])) {
                echo json_encode(['success' => false, 'message' => 'Item ID required']);
                exit;
            }

            $fields = [
                'day_offset = :day_offset',
                'age_label = :age_label',
                'vaccine_name = :vaccine_name',
                'route = :route',
                'dose = :dose',
                'company_batch = :company_batch',
                'notes = :notes'
            ];
            $params = [
                ':id'            => (int)$data['id'],
                ':day_offset'    => (int)$data['day_offset'],
                ':age_label'     => trim($data['age_label'] ?? ''),
                ':vaccine_name'  => trim($data['vaccine_name'] ?? ''),
                ':route'         => trim($data['route'] ?? ''),
                ':dose'          => trim($data['dose'] ?? ''),
                ':company_batch' => trim($data['company_batch'] ?? ''),
                ':notes'         => trim($data['notes'] ?? '')
            ];

            // Preserve existing status and executed_date unless explicitly sent
            if (array_key_exists('status', $data)) {
                $fields[] = 'status = :status';
                $params[':status'] = trim($data['status'] ?? 'Pending');
            }
            if (array_key_exists('executed_date', $data)) {
                $fields[] = 'executed_date = :executed_date';
                $params[':executed_date'] = !empty($data['executed_date']) ? trim($data['executed_date']) : null;
            }

            $stmt = $db->prepare('UPDATE schedule_items SET ' . implode(', ', $fields) . ' WHERE id = :id');
            $stmt->execute($params);

            echo json_encode(['success' => true, 'message' => 'Item updated successfully']);
            break;

        case 'update_status':
            if (empty($data['id']) || empty($data['status'])) {
                echo json_encode(['success' => false, 'message' => 'ID and status required']);
                exit;
            }

            $status = trim($data['status']);
            $executedDate = ($status === 'Done')
                ? (!empty($data['executed_date']) ? trim($data['executed_date']) : date('Y-m-d'))
                : null;

            $fields = ['status = :status', 'executed_date = :executed_date'];
            $params = [
                ':id'            => (int)$data['id'],
                ':status'        => $status,
                ':executed_date' => $executedDate
            ];

            if (array_key_exists('company_batch', $data)) {
                $fields[] = 'company_batch = :company_batch';
                $params[':company_batch'] = trim($data['company_batch'] ?? '');
            }
            if (array_key_exists('notes', $data)) {
                $fields[] = 'notes = :notes';
                $params[':notes'] = trim($data['notes'] ?? '');
            }

            $stmt = $db->prepare('UPDATE schedule_items SET ' . implode(', ', $fields) . ' WHERE id = :id');
            $stmt->execute($params);

            echo json_encode(['success' => true, 'message' => 'Status updated']);
            break;

        case 'delete_item':
            if (empty($data['id'])) {
                echo json_encode(['success' => false, 'message' => 'Item ID required']);
                exit;
            }

            $stmt = $db->prepare("DELETE FROM schedule_items WHERE id = :id");
            $stmt->execute([':id' => (int)$data['id']]);

            echo json_encode(['success' => true, 'message' => 'Item deleted']);
            break;

        case 'reset_schedule':
            if (empty($data['batch_fk_id'])) {
                echo json_encode(['success' => false, 'message' => 'Batch ID required']);
                exit;
            }
            $batchFkId = (int)$data['batch_fk_id'];
            $db->prepare("DELETE FROM schedule_items WHERE batch_fk_id = :batch_fk_id")->execute([':batch_fk_id' => $batchFkId]);
            Database::seedDefaultScheduleForBatch($batchFkId);
            echo json_encode(['success' => true, 'message' => 'Schedule reset to standard photo default']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
