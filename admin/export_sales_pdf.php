<?php
require "../config/db.php";
require "../vendor/autoload.php";
use Dompdf\Dompdf;

$q=$conn->query("
SELECT u.name,
SUM(total_usd),SUM(paid_usd),
SUM(total_ld),SUM(paid_ld)
FROM sales s JOIN users u ON u.id=s.user_id GROUP BY u.id
");

$html="<h3>Sales Report</h3><table border='1' width='100%'>
<tr><th>Cashier</th><th>USD</th><th>Paid</th><th>LD</th><th>Paid</th></tr>";

while($r=$q->fetch(PDO::FETCH_NUM)){
$html.="<tr><td>$r[0]</td><td>$r[1]</td><td>$r[2]</td><td>$r[3]</td><td>$r[4]</td></tr>";
}
$html.="</table>";

$pdf=new Dompdf();
$pdf->loadHtml($html);
$pdf->render();
$pdf->stream("sales_report.pdf");
