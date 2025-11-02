<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

// เชื่อมต่อฐานข้อมูล Dashboard
$mysqli = new mysqli("localhost", "root", "", "retail_dw"); // ถ้าเป็น angsila ให้ใช้ user/password ของระบบ

if ($mysqli->connect_error) {
  die("Database connection failed: " . $mysqli->connect_error);
}

// ดึงข้อมูลจากวิว
$monthly = $mysqli->query("SELECT ym, net_sales FROM v_monthly_sales ORDER BY ym DESC LIMIT 12");
$category = $mysqli->query("SELECT category, net_sales FROM v_sales_by_category");
$region = $mysqli->query("SELECT region, net_sales FROM v_sales_by_region");
$top_products = $mysqli->query("SELECT product_name, qty_sold, net_sales FROM v_top_products");
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>Dashboard ยอดขาย</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container mt-4">
    <h3>📊 ยินดีต้อนรับ <?php echo htmlspecialchars($_SESSION['display_name']); ?></h3>
    <a href="logout.php" class="btn btn-danger btn-sm float-end">ออกจากระบบ</a>
    <hr>

    <div class="row">
      <div class="col-md-6">
        <div class="card p-3 mb-3 shadow-sm">
          <h5>ยอดขายรายเดือน (บาท)</h5>
          <canvas id="chartMonth"></canvas>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card p-3 mb-3 shadow-sm">
          <h5>ยอดขายตามหมวดสินค้า</h5>
          <canvas id="chartCategory"></canvas>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        <div class="card p-3 mb-3 shadow-sm">
          <h5>ยอดขายตามภูมิภาค</h5>
          <canvas id="chartRegion"></canvas>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card p-3 mb-3 shadow-sm">
          <h5>สินค้าขายดี 10 อันดับ</h5>
          <ul class="list-group">
            <?php while ($row = $top_products->fetch_assoc()): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <?php echo htmlspecialchars($row['product_name']); ?>
                <span class="badge bg-success">
                  <?php echo number_format($row['net_sales']); ?> ฿
                </span>
              </li>
            <?php endwhile; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <script>
    // ข้อมูลรายเดือน
    const monthLabels = [<?php while ($r=$monthly->fetch_assoc()){echo "'".$r['ym']."',";} ?>];
    const monthData = [<?php $monthly->data_seek(0); while ($r=$monthly->fetch_assoc()){echo $r['net_sales'].",";} ?>];
    new Chart(document.getElementById('chartMonth'), {
      type: 'line',
      data: {
        labels: monthLabels.reverse(),
        datasets: [{
          label: 'ยอดขาย (บาท)',
          data: monthData.reverse(),
          borderColor: 'rgb(75, 192, 192)',
          fill: false
        }]
      }
    });

    // ข้อมูลตามหมวดสินค้า
    const catLabels = [<?php while ($r=$category->fetch_assoc()){echo "'".$r['category']."',";} ?>];
    const catData = [<?php $category->data_seek(0); while ($r=$category->fetch_assoc()){echo $r['net_sales'].",";} ?>];
    new Chart(document.getElementById('chartCategory'), {
      type: 'pie',
      data: {
        labels: catLabels,
        datasets: [{
          data: catData,
          backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0']
        }]
      }
    });

    // ข้อมูลตามภูมิภาค
    const regLabels = [<?php while ($r=$region->fetch_assoc()){echo "'".$r['region']."',";} ?>];
    const regData = [<?php $region->data_seek(0); while ($r=$region->fetch_assoc()){echo $r['net_sales'].",";} ?>];
    new Chart(document.getElementById('chartRegion'), {
      type: 'bar',
      data: {
        labels: regLabels,
        datasets: [{
          label: 'ยอดขาย (บาท)',
          data: regData,
          backgroundColor: '#36A2EB'
        }]
      }
    });
  </script>
</body>
</html>

<body class="p-3 p-md-4">

<a href="logout.php" class="btn btn-danger logout">Logout</a>

<div class="container-fluid">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="mb-0">ยอดขาย (Retail DW) — Dashboard</h2>
    <span class="sub">แหล่งข้อมูล: MySQL (mysqli)</span>
  </div>

  <!-- KPI -->
  <div class="grid mb-3">
    <div class="card p-3 col-4">
      <h5>ยอดขาย 30 วัน</h5>
      <div class="kpi">฿<?= nf($kpi['sales_30d']) ?></div>
    </div>
    <div class="card p-3 col-4">
      <h5>จำนวนชิ้นขาย 30 วัน</h5>
      <div class="kpi"><?= number_format((int)$kpi['qty_30d']) ?> ชิ้น</div>
    </div>
    <div class="card p-3 col-4">
      <h5>จำนวนผู้ซื้อ 30 วัน</h5>
      <div class="kpi"><?= number_format((int)$kpi['buyers_30d']) ?> คน</div>
    </div>
  </div>

  <!-- Charts grid -->
  <div class="grid">
    <div class="card p-3 col-8"><h5 class="mb-2">ยอดขายรายเดือน (2 ปี)</h5><canvas id="chartMonthly"></canvas></div>
    <div class="card p-3 col-4"><h5 class="mb-2">สัดส่วนยอดขายตามหมวด</h5><canvas id="chartCategory"></canvas></div>
    <div class="card p-3 col-6"><h5 class="mb-2">Top 10 สินค้าขายดี</h5><canvas id="chartTopProducts"></canvas></div>
    <div class="card p-3 col-6"><h5 class="mb-2">ยอดขายตามภูมิภาค</h5><canvas id="chartRegion"></canvas></div>
    <div class="card p-3 col-6"><h5 class="mb-2">วิธีการชำระเงิน</h5><canvas id="chartPayment"></canvas></div>
    <div class="card p-3 col-6"><h5 class="mb-2">ยอดขายรายชั่วโมง</h5><canvas id="chartHourly"></canvas></div>
    <div class="card p-3 col-12"><h5 class="mb-2">ลูกค้าใหม่ vs ลูกค้าเดิม (รายวัน)</h5><canvas id="chartNewReturning"></canvas></div>
  </div>
</div>

<script>
// PHP -> JS
const monthly = <?= json_encode($monthly, JSON_UNESCAPED_UNICODE) ?>;
const category = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;
const region = <?= json_encode($region, JSON_UNESCAPED_UNICODE) ?>;
const topProducts = <?= json_encode($topProducts, JSON_UNESCAPED_UNICODE) ?>;
const payment = <?= json_encode($payment, JSON_UNESCAPED_UNICODE) ?>;
const hourly = <?= json_encode($hourly, JSON_UNESCAPED_UNICODE) ?>;
const newReturning = <?= json_encode($newReturning, JSON_UNESCAPED_UNICODE) ?>;

const toXY = (arr, x, y) => ({ labels: arr.map(o=>o[x]), values: arr.map(o=>parseFloat(o[y])) });

// Monthly
(() => {
  const {labels, values} = toXY(monthly, 'ym', 'net_sales');
  new Chart(document.getElementById('chartMonthly'), {
    type: 'line',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values, tension: .25, fill: true }] },
    options: { plugins:{legend:{labels:{color:'#e5e7eb'}}}, scales:{x:{ticks:{color:'#c7d2fe'}, grid:{color:'rgba(255,255,255,.08)'}},y:{ticks:{color:'#c7d2fe'}, grid:{color:'rgba(255,255,255,.08)'}}}}
  });
})();

// Category
(() => {
  const {labels, values} = toXY(category, 'category', 'net_sales');
  new Chart(document.getElementById('chartCategory'), {
    type: 'doughnut',
    data: { labels, datasets:[{ data: values }] },
    options: { plugins:{legend:{position:'bottom', labels:{color:'#e5e7eb'}}} }
  });
})();

// Top products
(() => {
  const labels = topProducts.map(o=>o.product_name);
  const qty = topProducts.map(o=>parseInt(o.qty_sold));
  new Chart(document.getElementById('chartTopProducts'), {
    type: 'bar',
    data: { labels, datasets:[{ label:'ชิ้นที่ขาย', data:qty }] },
    options:{ indexAxis:'y', plugins:{legend:{labels:{color:'#e5e7eb'}}}, scales:{x:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}},y:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}}}}
  });
})();

// Region
(() => {
  const {labels, values} = toXY(region, 'region', 'net_sales');
  new Chart(document.getElementById('chartRegion'), {
    type:'bar',
    data:{labels,datasets:[{label:'ยอดขาย (฿)',data:values}]},
    options:{plugins:{legend:{labels:{color:'#e5e7eb'}}}, scales:{x:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}},y:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}}}}
  });
})();

// Payment
(() => {
  const {labels, values} = toXY(payment, 'payment_method', 'net_sales');
  new Chart(document.getElementById('chartPayment'), {
    type:'pie', data:{labels,datasets:[{data:values}]}, options:{plugins:{legend:{position:'bottom',labels:{color:'#e5e7eb'}}}}
  });
})();

// Hourly
(() => {
  const {labels, values} = toXY(hourly, 'hour_of_day', 'net_sales');
  new Chart(document.getElementById('chartHourly'), {
    type:'bar', data:{labels,datasets:[{label:'ยอดขาย (฿)',data:values}]}, options:{plugins:{legend:{labels:{color:'#e5e7eb'}}}, scales:{x:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}},y:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}}}}
  });
})();

// New vs Returning
(() => {
  const labels = newReturning.map(o=>o.date_key);
  const newC = newReturning.map(o=>parseFloat(o.new_customer_sales));
  const retC = newReturning.map(o=>parseFloat(o.returning_sales));
  new Chart(document.getElementById('chartNewReturning'), {
    type:'line',
    data:{labels,datasets:[{label:'ลูกค้าใหม่ (฿)',data:newC,tension:.25,fill:false},{label:'ลูกค้าเดิม (฿)',data:retC,tension:.25,fill:false}]},
    options:{plugins:{legend:{labels:{color:'#e5e7eb'}}}, scales:{x:{ticks:{color:'#c7d2fe',maxTicksLimit:12},grid:{color:'rgba(255,255,255,.08)'}},y:{ticks:{color:'#c7d2fe'},grid:{color:'rgba(255,255,255,.08)'}}}}
  });
})();
</script>
</body>
</html>
