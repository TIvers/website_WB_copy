<?php
include 'db.php';
header('Content-Type: application/json');
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

try {
    $pdo = getDbConnection();
    $spreadsheet = new Spreadsheet();
    $stmt = $pdo->query("SELECT DISTINCT tg_nick_manager FROM products WHERE tg_nick_manager IS NOT NULL AND tg_nick_manager != ''");
    $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $headerStyle = [
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFE0B2']]
    ];
    $contentStyle = [
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
    ];

    $managerPayments = [];

    foreach ($managers as $manager) {
        $managerNick = $manager['tg_nick_manager'];
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle($managerNick);
        $sheet->setCellValue('A1', 'Пользователь');
        $sheet->setCellValue('B1', 'Дата перехода на 1 шаг');
        $sheet->setCellValue('C1', 'Время завершения финального шага');
        $sheet->setCellValue('D1', 'Артикул товара');
        $sheet->setCellValue('E1', 'Выплата');
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);
        $sheet->getRowDimension('1')->setRowHeight(20);

        $stmt = $pdo->prepare("
            SELECT 
                u.username AS user,
                s.completed_at,
                s.receipt_timestamp,
                COALESCE(s.modified_payment, p.market_price - p.your_price) AS payment,
                s.updated_at,
                p.article,
                s.modified_payment,
                u.id_usertg
            FROM steps s
            INNER JOIN products p ON s.id_product = p.id
            INNER JOIN users u ON s.id_usertg = u.id_usertg
            WHERE p.tg_nick_manager = :managerNick AND s.step = 'Завершено' AND s.status = 3
            ORDER BY s.updated_at DESC
        ");
        $stmt->execute(['managerNick' => $managerNick]);
        $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $rowIndex = 2;
        $totalSpecifiedPayment = 0;
        $totalCalculatedPayment = 0;
        foreach ($steps as $step) {
            $username = !is_null($step['user']) ? $step['user'] : 'Не найден username. Id = ' . $step['id_usertg'];
            $sheet->setCellValue('A' . $rowIndex, $username);
            $sheet->setCellValue('B' . $rowIndex, $step['updated_at']);
            $sheet->setCellValue('C' . $rowIndex, $step['completed_at']);
            $sheet->setCellValue('D' . $rowIndex, $step['article']);
            $sheet->setCellValue('E' . $rowIndex, $step['payment']);
            if (!is_null($step['modified_payment'])) {
                $sheet->getStyle('E' . $rowIndex)->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFBBDEFB');
                $totalSpecifiedPayment += $step['payment'];
            } else {
                $sheet->getStyle('E' . $rowIndex)->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFCDD2');
                $totalCalculatedPayment += $step['payment'];
            }
            $sheet->getStyle('A' . $rowIndex . ':E' . $rowIndex)->applyFromArray($contentStyle);
            $sheet->getRowDimension($rowIndex)->setRowHeight(20);
            $rowIndex++;
        }

        $managerPayments[$managerNick] = [
            'specified' => $totalSpecifiedPayment,
            'calculated' => $totalCalculatedPayment
        ];
        foreach (range('A', 'E') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
    }

    $summarySheet = $spreadsheet->createSheet();
    $summarySheet->setTitle('Суммы выплат');
    $summarySheet->setCellValue('A1', 'Менеджер');
    $summarySheet->setCellValue('B1', 'Указанные выплаты');
    $summarySheet->setCellValue('C1', 'Посчитанные выплаты');
    $summarySheet->setCellValue('D1', 'Общая сумма');
    $summarySheet->getStyle('A1:D1')->applyFromArray($headerStyle);
    $summarySheet->getRowDimension('1')->setRowHeight(20);

    $rowIndex = 2;
    $totalSpecifiedAll = 0;
    $totalCalculatedAll = 0;
    foreach ($managerPayments as $managerNick => $payments) {
        $totalSpecifiedAll += $payments['specified'];
        $totalCalculatedAll += $payments['calculated'];
        $totalAll = $payments['specified'] + $payments['calculated'];
        $summarySheet->setCellValue('A' . $rowIndex, $managerNick);
        $summarySheet->setCellValue('B' . $rowIndex, $payments['specified']);
        $summarySheet->setCellValue('C' . $rowIndex, $payments['calculated']);
        $summarySheet->setCellValue('D' . $rowIndex, $totalAll);
        $summarySheet->getStyle('A' . $rowIndex . ':D' . $rowIndex)->applyFromArray($contentStyle);
        $summarySheet->getRowDimension($rowIndex)->setRowHeight(20);
        $rowIndex++;
    }

    $summarySheet->setCellValue('A' . $rowIndex, 'Итого');
    $summarySheet->setCellValue('B' . $rowIndex, $totalSpecifiedAll);
    $summarySheet->setCellValue('C' . $rowIndex, $totalCalculatedAll);
    $summarySheet->setCellValue('D' . $rowIndex, $totalSpecifiedAll + $totalCalculatedAll);
    $summarySheet->getStyle('A' . $rowIndex . ':D' . $rowIndex)->applyFromArray($headerStyle);
    $summarySheet->getRowDimension($rowIndex)->setRowHeight(20);
    foreach (range('A', 'D') as $columnID) {
        $summarySheet->getColumnDimension($columnID)->setAutoSize(true);
    }

    $spreadsheet->removeSheetByIndex(0);
    $filename = 'UserReport.xlsx';
    $temp_file = sys_get_temp_dir() . '/' . $filename;
    $writer = new Xlsx($spreadsheet);
    $writer->save($temp_file);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($temp_file));
    ob_clean();
    flush();
    readfile($temp_file);
    unlink($temp_file);

} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Ошибка при получении данных из базы: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Ошибка при создании Excel-файла: ' . $e->getMessage()
    ]);
}
?>