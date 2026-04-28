
<?php
include 'db.php';
header('Content-Type: application/json');
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;


try {
    $pdo = getDbConnection();
    $totalStyle = [
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFB2FFB2']]
    ];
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
    $secondHeaderStyle = [
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFC0CB']]
    ];
    $stmt = $pdo->query("SELECT DISTINCT tg_nick_manager FROM products WHERE tg_nick_manager IS NOT NULL AND tg_nick_manager != ''");
    $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $summarySheet = $spreadsheet->createSheet();
    $summarySheet->setTitle('Итоги');
    $summarySheet->setCellValue('A1', 'Менеджер');
    $summarySheet->setCellValue('B1', 'Общая сумма');
    $summarySheet->getStyle('A1:B1')->applyFromArray($headerStyle);
    $summarySheet->getRowDimension('1')->setRowHeight(20);
    $rowIndexSummary = 2;
    $grandTotal = 0;

    foreach ($managers as $manager) {
        $managerNick = $manager['tg_nick_manager'];


        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle($managerNick);


        $sheet->setCellValue('A1', 'Название товара');
        $sheet->setCellValue('B1', 'Средняя цена одной выплаты');
        $sheet->setCellValue('C1', 'Количество выплат');
        $sheet->setCellValue('D1', 'Сумма выплат');
        $sheet->setCellValue('E1', ''); // Пропуск
        $sheet->setCellValue('F1', 'Осталось выплатить (количество)');
        $sheet->setCellValue('G1', 'Осталось выплатить (сумма)');

        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);
        $sheet->getStyle('F1:G1')->applyFromArray($secondHeaderStyle);
        $sheet->getRowDimension('1')->setRowHeight(20);


        $stmt = $pdo->prepare("SELECT id, name, market_price, your_price FROM products WHERE tg_nick_manager = :managerNick");
        $stmt->execute(['managerNick' => $managerNick]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $rowIndex = 2;
        $totalBenefit = 0;
        $totalRemainingBenefit = 0;

        foreach ($products as $product) {
            $productId = $product['id'];
            $productName = $product['name'];
            $marketPrice = $product['market_price'];
            $yourPrice = $product['your_price'];


            $stmt = $pdo->prepare("SELECT modified_payment, status FROM steps WHERE id_product = :productId AND step = 'Завершено'");
            $stmt->execute(['productId' => $productId]);
            $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $stepCount = 0;
            $totalProductBenefit = 0;
            $remainingCount = 0;
            $remainingBenefit = 0;

            foreach ($steps as $step) {
                $benefit = !is_null($step['modified_payment']) ? $step['modified_payment'] : ($marketPrice - $yourPrice);


                if ($step['status'] == 3) { // Завершённый шаг
                    $stepCount++;
                    $totalProductBenefit += $benefit;
                } elseif (in_array($step['status'], [1, 2])) { // Оставшиеся выплаты
                    $remainingCount++;
                    $remainingBenefit += $benefit;
                }
            }

            $totalRemainingBenefit += $remainingBenefit;


            $sheet->setCellValue('A' . $rowIndex, $productName);
            $sheet->setCellValue('B' . $rowIndex, $marketPrice - $yourPrice); // Средняя цена одной выплаты
            $sheet->setCellValue('C' . $rowIndex, $stepCount);
            $sheet->setCellValue('D' . $rowIndex, $totalProductBenefit);
            $sheet->setCellValue('E' . $rowIndex, ''); // Пропуск
            $sheet->setCellValue('F' . $rowIndex, $remainingCount);
            $sheet->setCellValue('G' . $rowIndex, $remainingBenefit);

            $sheet->getStyle('A' . $rowIndex . ':G' . $rowIndex)->applyFromArray($contentStyle);
            $sheet->getRowDimension($rowIndex)->setRowHeight(20);

            $sheet->getStyle('B' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0 ₽');
            $sheet->getStyle('D' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0 ₽');
            $sheet->getStyle('G' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0 ₽');

            $totalBenefit += $totalProductBenefit;
            $rowIndex++;
        }


        $sheet->setCellValue('C' . $rowIndex, 'Итого');
        $sheet->setCellValue('D' . $rowIndex, $totalBenefit);
        $sheet->setCellValue('E' . $rowIndex, ''); // Пропуск
        $sheet->setCellValue('F' . $rowIndex, 'Итого');
        $sheet->setCellValue('G' . $rowIndex, $totalRemainingBenefit);

        $sheet->getStyle('C' . $rowIndex . ':D' . $rowIndex)->applyFromArray($totalStyle);
        $sheet->getStyle('F' . $rowIndex . ':G' . $rowIndex)->applyFromArray($totalStyle);


        $redStyle = [
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFF6666']]
        ];
        $sheet->getStyle('F' . $rowIndex . ':G' . $rowIndex)->applyFromArray($redStyle);

        $sheet->getStyle('D' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0 ₽');
        $sheet->getStyle('G' . $rowIndex)->getNumberFormat()->setFormatCode('#,##0 ₽');

        foreach (range('A', 'G') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }


        $summarySheet->setCellValue('A' . $rowIndexSummary, $managerNick);
        $summarySheet->setCellValue('B' . $rowIndexSummary, $totalBenefit);

        $summarySheet->getStyle('A' . $rowIndexSummary . ':B' . $rowIndexSummary)->applyFromArray($contentStyle);
        $summarySheet->getStyle('B' . $rowIndexSummary)->getNumberFormat()->setFormatCode('#,##0 ₽');

        $grandTotal += $totalBenefit;
        $rowIndexSummary++;
    }


    $summarySheet->setCellValue('A' . $rowIndexSummary, 'Общая сумма');
    $summarySheet->setCellValue('B' . $rowIndexSummary, $grandTotal);

    $summarySheet->getStyle('A' . $rowIndexSummary . ':B' . $rowIndexSummary)->applyFromArray($totalStyle);
    $summarySheet->getStyle('B' . $rowIndexSummary)->getNumberFormat()->setFormatCode('#,##0 ₽');


    $summarySheet->getColumnDimension('A')->setWidth(30); // Ширина для столбца "Менеджер"
    $summarySheet->getColumnDimension('B')->setWidth(20); // Ширина для столбца "Общая сумма"


    $summarySheetIndex = $spreadsheet->getIndex($summarySheet);
    $spreadsheet->setActiveSheetIndex($spreadsheet->getSheetCount() - 1);


    $spreadsheet->removeSheetByIndex(0);


    $filename = 'ManagerReport.xlsx';
    $temp_file = sys_get_temp_dir() . '/' . $filename;

    $writer = new Xlsx($spreadsheet);
    $writer->save($temp_file);


    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($temp_file));
    

    ob_clean(); // Очистка буфера вывода
    flush(); // Сброс системы вывода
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
