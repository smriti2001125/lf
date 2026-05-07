<?php
$pageTitle = 'Report Found Item';
require_once 'includes/header.php';
require_once 'includes/matching.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title           = trim($_POST['title'] ?? '');
    $category        = trim($_POST['category'] ?? '');
    $description     = trim($_POST['description'] ?? '');
    $location        = trim($_POST['location'] ?? '');
    $date            = $_POST['date_occurred'] ?? '';
    $hidden_color    = trim($_POST['hidden_color'] ?? '');
    $hidden_brand    = trim($_POST['hidden_brand'] ?? '');
    $hidden_marks    = trim($_POST['hidden_marks'] ?? '');
    $hidden_location = trim($_POST['hidden_location'] ?? '');
    $hidden_contents = trim($_POST['hidden_contents'] ?? '');
    $hidden_serial   = trim($_POST['hidden_serial'] ?? '');
    $hidden_purchase = trim($_POST['hidden_purchase'] ?? '');
    $latitude        = !empty($_POST['latitude'])  ? (float)$_POST['latitude']  : null;
    $longitude       = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;

    if (!$title || !$category || !$description || !$location || !$date) {
        $error = 'Please fill in all required fields.';
    } else {
        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $imageName = uniqid('img_') . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $imageName))
                    $error = 'Failed to upload image.';
            } else { $error = 'Image must be jpg, jpeg, png, gif, or webp.'; }
        }
        if (!$error) {
            $stmt = $pdo->prepare("INSERT INTO items
                (user_id,type,title,category,description,location,date_occurred,image,
                 hidden_color,hidden_brand,hidden_marks,hidden_location,
                 hidden_contents,hidden_serial,hidden_purchase,
                 latitude,longitude)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $_SESSION['user_id'],'found',
                $title,$category,$description,$location,$date,$imageName,
                $hidden_color,$hidden_brand,$hidden_marks,$hidden_location,
                $hidden_contents,$hidden_serial,$hidden_purchase,
                $latitude,$longitude
            ]);
            runMatching($pdo, $pdo->lastInsertId(), 'found');
            $success = 'Found item reported successfully. Thank you for helping someone!';
        }
    }
}
$cats = ['Wallet/Purse','Phone','Keys','Bag/Backpack','ID/Documents','Jewellery','Electronics','Clothing','Books/Notes','Other'];
?>
<div style="max-width:660px;margin:0 auto;">
<div class="page-header">
    <h1>Report a Found Item</h1>
    <p>Public details are visible to everyone. Verification details are private and only used to confirm ownership claims.</p>
</div>
<?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
<div class="form-card" style="max-width:100%;">
<form method="POST" enctype="multipart/form-data">

    <div class="section-label">Public Details</div>
    <div class="form-group">
        <label>Title <span style="color:var(--lost)">*</span></label>
        <input type="text" name="title" placeholder="e.g. Blue Nokia phone" required value="<?php echo htmlspecialchars($_POST['title']??''); ?>">
    </div>
    <div class="form-row">
        <div class="form-group">
            <label>Category <span style="color:var(--lost)">*</span></label>
            <select name="category" required>
                <option value="">Select category</option>
                <?php foreach ($cats as $cat): ?>
                <option value="<?php echo $cat; ?>" <?php if(($_POST['category']??'')===$cat) echo 'selected'; ?>><?php echo $cat; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Date found <span style="color:var(--lost)">*</span></label>
            <input type="date" name="date_occurred" required value="<?php echo htmlspecialchars($_POST['date_occurred']??''); ?>">
        </div>
    </div>
    <div class="form-group">
        <label>General location <span style="color:var(--lost)">*</span></label>
        <input type="text" name="location" id="locationText" placeholder="e.g. Food Court, Level 1" required value="<?php echo htmlspecialchars($_POST['location']??''); ?>">
    </div>
    <div class="form-group">
        <label>Description <span style="color:var(--lost)">*</span></label>
        <textarea name="description" placeholder="Describe the item in general terms visible to the public..." required><?php echo htmlspecialchars($_POST['description']??''); ?></textarea>
    </div>
    <div class="form-group">
        <label>Photo <span class="hint">(optional)</span></label>
        <input type="file" name="image" id="image" accept="image/*">
        <img id="image-preview" src="" alt="Preview">
    </div>

    <hr class="form-divider">
    <div class="section-label">Pin Location on Mall Map <span class="hint">(optional)</span></div>
    <div class="alert alert-info" style="margin-bottom:.75rem;font-size:.82rem;">
        Click on a zone in the Copenhagen Central Mall map below to pin where you found the item. Switch floors using the buttons.
    </div>

    <!-- Floor switcher -->
    <div style="display:flex;gap:.4rem;margin-bottom:.6rem;flex-wrap:wrap;">
        <button type="button" class="btn btn-primary btn-sm" onclick="switchPinFloor(1)" id="pf-btn-1">Ground Floor</button>
        <button type="button" class="btn btn-ghost btn-sm"  onclick="switchPinFloor(2)" id="pf-btn-2">Level 1</button>
        <button type="button" class="btn btn-ghost btn-sm"  onclick="switchPinFloor(3)" id="pf-btn-3">Level B1 — Parking</button>
    </div>

    <!-- SVG MAP -->
    <div style="border-radius:var(--r);overflow:hidden;border:1.5px solid var(--border);margin-bottom:.6rem;position:relative;background:#ddd9d0;cursor:crosshair;">

        <!-- Ground Floor -->
        <svg class="pin-floor-svg" id="pf1" viewBox="0 0 900 400" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:block;">
            <rect width="900" height="400" fill="#ddd9d0"/>
            <rect x="15" y="15" width="870" height="330" rx="8" fill="#ECEAE5" stroke="#B4B2A9" stroke-width="1"/>
            <rect x="15" y="345" width="870" height="45" rx="5" fill="#C8C5BC" stroke="#999994" stroke-width="0.5"/>
            <text x="450" y="372" text-anchor="middle" font-size="11" font-weight="600" fill="#5F5E5A">▼ MAIN ENTRANCE · GROUND FLOOR</text>
            <rect x="15" y="152" width="870" height="52" fill="#E0DDD6"/>
            <line x1="15" y1="178" x2="885" y2="178" stroke="#C8C5BC" stroke-width="1" stroke-dasharray="6 5"/>
            <rect x="400" y="15" width="70" height="330" fill="#E0DDD6"/>
            <!-- CS DESK -->
            <g class="pin-zone" id="pz-cs" data-zone="Main Entrance, Ground Floor" data-lat="55.67260" data-lng="12.56550" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="370" y="278" width="130" height="62" rx="5" fill="#C0DD97" stroke="#639922" stroke-width="1"/>
                <text x="435" y="302" text-anchor="middle" font-size="9" font-weight="700" fill="#27500A">CUSTOMER SERVICE</text>
                <text x="435" y="314" text-anchor="middle" font-size="7.5" fill="#3B6D11">Lost &amp; Found Desk</text>
                <text x="435" y="326" text-anchor="middle" font-size="7" fill="#3B6D11">Ground Floor, Main Entrance</text>
            </g>
            <!-- JEWELLERY -->
            <g class="pin-zone" id="pz-jewellery" data-zone="Jewellery Section, Level 1" data-lat="55.67275" data-lng="12.56510" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="22" y="22" width="168" height="122" rx="5" fill="#F4C0D1" stroke="#D4537E" stroke-width="0.5"/>
                <text x="106" y="80" text-anchor="middle" font-size="11" font-weight="700" fill="#72243E">JEWELLERY</text>
                <text x="106" y="95" text-anchor="middle" font-size="8.5" fill="#993556">Section · Level 1</text>
            </g>
            <!-- BOOKSHOP -->
            <g class="pin-zone" id="pz-bookshop" data-zone="Bookshop, Ground Floor" data-lat="55.67268" data-lng="12.56525" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="198" y="22" width="194" height="122" rx="5" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
                <text x="295" y="80" text-anchor="middle" font-size="11" font-weight="700" fill="#0C447C">BOOKSHOP</text>
                <text x="295" y="95" text-anchor="middle" font-size="8.5" fill="#185FA5">Books · Stationery</text>
            </g>
            <!-- COFFEE SHOP -->
            <g class="pin-zone" id="pz-coffee" data-zone="Coffee Shop, Ground Floor" data-lat="55.67255" data-lng="12.56570" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="478" y="22" width="168" height="122" rx="5" fill="#FAC775" stroke="#BA7517" stroke-width="0.5"/>
                <text x="562" y="80" text-anchor="middle" font-size="11" font-weight="700" fill="#412402">COFFEE SHOP</text>
                <text x="562" y="95" text-anchor="middle" font-size="8.5" fill="#633806">Café · Light Meals</text>
            </g>
            <!-- FASHION -->
            <g class="pin-zone" id="pz-fashion" data-zone="Fashion Zone, Ground Floor" data-lat="55.67248" data-lng="12.56590" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="654" y="22" width="216" height="122" rx="5" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
                <text x="762" y="80" text-anchor="middle" font-size="11" font-weight="700" fill="#0C447C">FASHION ZONE</text>
                <text x="762" y="95" text-anchor="middle" font-size="8.5" fill="#185FA5">Clothing · Accessories</text>
            </g>
            <!-- SPORTS -->
            <g class="pin-zone" id="pz-sports" data-zone="Sports Zone, Level 2" data-lat="55.67242" data-lng="12.56530" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="22" y="212" width="368" height="60" rx="5" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
                <text x="206" y="240" text-anchor="middle" font-size="11" font-weight="700" fill="#0C447C">SPORTS ZONE</text>
                <text x="206" y="255" text-anchor="middle" font-size="8.5" fill="#185FA5">Sports · Outdoors · Fitness</text>
            </g>
            <!-- BEAUTY -->
            <g class="pin-zone" id="pz-beauty" data-zone="Beauty &amp; Cosmetics, Ground Floor" data-lat="55.67238" data-lng="12.56570" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="478" y="212" width="168" height="60" rx="5" fill="#F4C0D1" stroke="#D4537E" stroke-width="0.5"/>
                <text x="562" y="240" text-anchor="middle" font-size="11" font-weight="700" fill="#72243E">BEAUTY</text>
                <text x="562" y="255" text-anchor="middle" font-size="8.5" fill="#993556">Cosmetics · Skincare</text>
            </g>
            <!-- PHARMACY -->
            <g class="pin-zone" id="pz-pharmacy" data-zone="Pharmacy, Ground Floor" data-lat="55.67234" data-lng="12.56595" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="654" y="212" width="216" height="60" rx="5" fill="#C0DD97" stroke="#639922" stroke-width="0.5"/>
                <text x="762" y="240" text-anchor="middle" font-size="11" font-weight="700" fill="#27500A">PHARMACY</text>
                <text x="762" y="255" text-anchor="middle" font-size="8.5" fill="#3B6D11">Health &amp; Wellness</text>
            </g>
            <rect x="342" y="28" width="42" height="36" rx="3" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="363" y="42" text-anchor="middle" font-size="7" font-weight="600" fill="#444441">ESC</text>
            <text x="363" y="56" text-anchor="middle" font-size="11" fill="#444441">⬆</text>
            <rect x="448" y="28" width="36" height="36" rx="3" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="466" y="50" text-anchor="middle" font-size="11" fill="#444441">🛗</text>
            <rect x="342" y="162" width="36" height="32" rx="3" fill="#B4B2A9" stroke="#5F5E5A" stroke-width="0.5"/>
            <text x="360" y="184" text-anchor="middle" font-size="14" fill="#2C2C2A">🚻</text>
            <rect x="448" y="162" width="36" height="32" rx="3" fill="#B4B2A9" stroke="#5F5E5A" stroke-width="0.5"/>
            <text x="466" y="184" text-anchor="middle" font-size="14" fill="#2C2C2A">🚻</text>
            <circle cx="435" cy="178" r="14" fill="#F1EFE8" stroke="#D3D1C7" stroke-width="0.5"/>
            <text x="435" y="183" text-anchor="middle" font-size="11" fill="#888780">★</text>
            <text x="108" y="10" text-anchor="middle" font-size="8" fill="#888780">WEST WING</text>
            <text x="762" y="10" text-anchor="middle" font-size="8" fill="#888780">EAST WING</text>
            <circle id="pin-dot-1" cx="-99" cy="-99" r="10" fill="#1a7a4a" stroke="#fff" stroke-width="2" pointer-events="none"/>
            <text id="pin-label-1" x="-99" y="-99" text-anchor="middle" font-size="8" fill="#1a7a4a" font-weight="700" font-family="sans-serif" pointer-events="none"></text>
        </svg>

        <!-- Level 1 -->
        <svg class="pin-floor-svg" id="pf2" viewBox="0 0 900 400" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:none;">
            <rect width="900" height="400" fill="#ddd9d0"/>
            <rect x="15" y="15" width="870" height="375" rx="8" fill="#ECEAE5" stroke="#B4B2A9" stroke-width="1"/>
            <rect x="15" y="152" width="870" height="52" fill="#E0DDD6"/>
            <line x1="15" y1="178" x2="885" y2="178" stroke="#C8C5BC" stroke-width="1" stroke-dasharray="6 5"/>
            <rect x="400" y="15" width="70" height="375" fill="#E0DDD6"/>
            <!-- FOOD COURT -->
            <g class="pin-zone" id="pz-foodcourt" data-zone="Food Court, Level 1" data-lat="55.67260" data-lng="12.56545" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="22" y="212" width="368" height="168" rx="5" fill="#FAEEDA" stroke="#BA7517" stroke-width="1"/>
                <text x="206" y="278" text-anchor="middle" font-size="13" font-weight="700" fill="#633806">🍽 FOOD COURT</text>
                <text x="206" y="295" text-anchor="middle" font-size="9" fill="#854F0B">Level 1 · Seating 400+</text>
                <rect x="36" y="310" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="65" y="326" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">SUSHI BAR</text>
                <rect x="102" y="310" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="131" y="326" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">PIZZA</text>
                <rect x="168" y="310" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="197" y="326" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">BURGERS</text>
                <rect x="234" y="310" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="263" y="326" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">NOODLES</text>
                <rect x="36" y="342" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="65" y="358" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">TACOS</text>
                <rect x="102" y="342" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="131" y="358" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">KEBAB</text>
                <rect x="168" y="342" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="197" y="358" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">RAMEN</text>
                <rect x="234" y="342" width="58" height="24" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
                <text x="263" y="358" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">SALADS</text>
            </g>
            <!-- VENDING -->
            <g class="pin-zone" id="pz-vending" data-zone="Vending Machines Area, Near Food Area" data-lat="55.67252" data-lng="12.56568" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="478" y="298" width="168" height="92" rx="5" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
                <text x="562" y="340" text-anchor="middle" font-size="11" font-weight="700" fill="#444441">VENDING</text>
                <text x="562" y="356" text-anchor="middle" font-size="8.5" fill="#5F5E5A">Machines · Level 2</text>
            </g>
            <!-- HOME GOODS -->
            <g class="pin-zone" id="pz-homegoods" data-zone="Home Goods, Level 1" data-lat="55.67248" data-lng="12.56580" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="478" y="212" width="392" height="80" rx="5" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
                <text x="674" y="248" text-anchor="middle" font-size="11" font-weight="700" fill="#0C447C">HOME GOODS &amp; DÉCOR</text>
                <text x="674" y="264" text-anchor="middle" font-size="8.5" fill="#185FA5">Furniture · Kitchenware · Textiles</text>
            </g>
            <g class="pin-zone" id="pz-elec" data-zone="Electronics Store, Level 1" data-lat="55.67272" data-lng="12.56515" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="22" y="22" width="168" height="122" rx="5" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
                <text x="106" y="82" text-anchor="middle" font-size="11" font-weight="700" fill="#0C447C">ELECTRONICS</text>
                <text x="106" y="97" text-anchor="middle" font-size="8.5" fill="#185FA5">Tech · Gadgets</text>
            </g>
            <g class="pin-zone" id="pz-shakeshack" data-zone="Shake Shack, Level 1" data-lat="55.67258" data-lng="12.56572" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="478" y="22" width="168" height="122" rx="5" fill="#FAC775" stroke="#BA7517" stroke-width="0.5"/>
                <text x="562" y="82" text-anchor="middle" font-size="11" font-weight="700" fill="#412402">SHAKE SHACK</text>
                <text x="562" y="97" text-anchor="middle" font-size="8.5" fill="#633806">Restaurant</text>
            </g>
            <g class="pin-zone" id="pz-cheesecake" data-zone="Cheesecake Factory, Level 1" data-lat="55.67245" data-lng="12.56595" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="654" y="22" width="216" height="122" rx="5" fill="#FAC775" stroke="#BA7517" stroke-width="0.5"/>
                <text x="762" y="78" text-anchor="middle" font-size="11" font-weight="700" fill="#412402">CHEESECAKE</text>
                <text x="762" y="94" text-anchor="middle" font-size="11" font-weight="700" fill="#412402">FACTORY</text>
            </g>
            <rect x="342" y="28" width="42" height="36" rx="3" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="363" y="42" text-anchor="middle" font-size="7" font-weight="600" fill="#444441">ESC</text>
            <text x="363" y="56" text-anchor="middle" font-size="11" fill="#444441">⬆</text>
            <rect x="448" y="28" width="36" height="36" rx="3" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="466" y="50" text-anchor="middle" font-size="11" fill="#444441">🛗</text>
            <rect x="342" y="162" width="36" height="32" rx="3" fill="#B4B2A9" stroke="#5F5E5A" stroke-width="0.5"/>
            <text x="360" y="184" text-anchor="middle" font-size="14" fill="#2C2C2A">🚻</text>
            <circle cx="435" cy="178" r="14" fill="#F1EFE8" stroke="#D3D1C7" stroke-width="0.5"/>
            <text x="435" y="183" text-anchor="middle" font-size="11" fill="#888780">★</text>
            <text x="450" y="10" text-anchor="middle" font-size="8" fill="#888780">LEVEL 1 — FOOD &amp; DINING</text>
            <circle id="pin-dot-2" cx="-99" cy="-99" r="10" fill="#1a7a4a" stroke="#fff" stroke-width="2" pointer-events="none"/>
            <text id="pin-label-2" x="-99" y="-99" text-anchor="middle" font-size="8" fill="#1a7a4a" font-weight="700" font-family="sans-serif" pointer-events="none"></text>
        </svg>

        <!-- Level B1 Parking -->
        <svg class="pin-floor-svg" id="pf3" viewBox="0 0 900 400" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:none;">
            <rect width="900" height="400" fill="#C8C5BC"/>
            <rect x="15" y="15" width="870" height="375" rx="8" fill="#D0CCC4" stroke="#999994" stroke-width="1"/>
            <rect x="15" y="55" width="870" height="10" fill="#B4B2A9" rx="2"/>
            <text x="450" y="64" text-anchor="middle" font-size="7.5" fill="#5F5E5A">LANE A →</text>
            <rect x="15" y="130" width="870" height="10" fill="#B4B2A9" rx="2"/>
            <text x="450" y="139" text-anchor="middle" font-size="7.5" fill="#5F5E5A">← LANE B</text>
            <rect x="15" y="205" width="870" height="10" fill="#B4B2A9" rx="2"/>
            <text x="450" y="214" text-anchor="middle" font-size="7.5" fill="#5F5E5A">LANE C →</text>
            <rect x="15" y="280" width="870" height="10" fill="#B4B2A9" rx="2"/>
            <text x="450" y="289" text-anchor="middle" font-size="7.5" fill="#5F5E5A">← LANE D</text>
            <rect x="22" y="67" width="856" height="57" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
            <?php for($x=90;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="67" x2="<?php echo $x;?>" y2="124" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
            <rect x="22" y="142" width="856" height="57" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
            <?php for($x=90;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="142" x2="<?php echo $x;?>" y2="199" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
            <rect x="22" y="217" width="856" height="57" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
            <?php for($x=90;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="217" x2="<?php echo $x;?>" y2="274" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
            <g class="pin-zone" id="pz-parking" data-zone="Parking Level B1" data-lat="55.67226" data-lng="12.56550" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="220" y="305" width="460" height="75" rx="7" fill="#B8B5AC" stroke="#999994" stroke-width="0.5"/>
                <text x="450" y="340" text-anchor="middle" font-size="14" font-weight="700" fill="#5F5E5A">🅿  PARKING LEVEL B1</text>
                <text x="450" y="358" text-anchor="middle" font-size="9.5" fill="#888780">400 spaces · EV Charging · Lifts to all floors</text>
            </g>
            <g class="pin-zone" id="pz-lift-b1" data-zone="Car Park, Level B1 — near Lift and Trolley Bay" data-lat="55.67226" data-lng="12.56590" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="762" y="305" width="118" height="75" rx="6" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
                <text x="821" y="335" text-anchor="middle" font-size="10" font-weight="600" fill="#444441">LIFT</text>
                <text x="821" y="352" text-anchor="middle" font-size="18" fill="#444441">🛗</text>
                <text x="821" y="372" text-anchor="middle" font-size="7.5" fill="#5F5E5A">+ Trolley Bay</text>
            </g>
            <g class="pin-zone" id="pz-lift-b1-w" data-zone="Car Park, Level B1 — West Entrance Lift" data-lat="55.67226" data-lng="12.56520" onclick="selectPinZone(this)" style="cursor:pointer">
                <rect x="22" y="305" width="90" height="75" rx="6" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
                <text x="67" y="335" text-anchor="middle" font-size="10" font-weight="600" fill="#444441">LIFT</text>
                <text x="67" y="352" text-anchor="middle" font-size="18" fill="#444441">🛗</text>
                <text x="67" y="372" text-anchor="middle" font-size="7.5" fill="#5F5E5A">All floors</text>
            </g>
            <rect x="28" y="25" width="26" height="26" rx="3" fill="#5F5E5A"/>
            <text x="41" y="43" text-anchor="middle" font-size="13" font-weight="700" fill="#fff">P</text>
            <rect x="846" y="25" width="26" height="26" rx="3" fill="#5F5E5A"/>
            <text x="859" y="43" text-anchor="middle" font-size="13" font-weight="700" fill="#fff">P</text>
            <text x="450" y="46" text-anchor="middle" font-size="11" font-weight="700" fill="#5F5E5A">LEVEL B1 — UNDERGROUND PARKING GARAGE</text>
            <circle id="pin-dot-3" cx="-99" cy="-99" r="10" fill="#1a7a4a" stroke="#fff" stroke-width="2" pointer-events="none"/>
            <text id="pin-label-3" x="-99" y="-99" text-anchor="middle" font-size="8" fill="#1a7a4a" font-weight="700" font-family="sans-serif" pointer-events="none"></text>
        </svg>

        <div id="pinMapTooltip" style="position:fixed;background:#1a1a2e;color:#fff;font-size:11px;padding:4px 9px;border-radius:4px;pointer-events:none;opacity:0;transition:opacity .1s;z-index:100;white-space:nowrap;"></div>
    </div>

    <input type="hidden" name="latitude"  id="latitude"  value="<?php echo htmlspecialchars($_POST['latitude']??''); ?>">
    <input type="hidden" name="longitude" id="longitude" value="<?php echo htmlspecialchars($_POST['longitude']??''); ?>">
    <div id="pinStatus" style="font-size:.78rem;color:var(--muted);margin-bottom:1rem;font-family:sans-serif;">
        No zone selected yet — click a zone on the map above to pin the location where you found the item.
    </div>

    <hr class="form-divider">
    <div class="section-label">Verification Details — Private</div>
    <div class="alert alert-info" style="margin-bottom:1rem;font-size:.82rem;">
        These details are <strong>never shown publicly</strong>. The admin uses them to verify the real owner.
        Fill in as many as possible — the more detail, the stronger the verification.
    </div>

    <div class="form-row">
        <div class="form-group">
            <label>Exact colour <span class="hint">(inside/lining/case too)</span></label>
            <input type="text" name="hidden_color" placeholder="e.g. Matte black outside, red lining inside" value="<?php echo htmlspecialchars($_POST['hidden_color']??''); ?>">
        </div>
        <div class="form-group">
            <label>Brand / model <span class="hint">(include model number)</span></label>
            <input type="text" name="hidden_brand" placeholder="e.g. Fossil Grant ME3110" value="<?php echo htmlspecialchars($_POST['hidden_brand']??''); ?>">
        </div>
    </div>

    <div class="form-group">
        <label>Unique physical marks <span class="hint">(scratches, engravings, stickers, labels)</span></label>
        <textarea name="hidden_marks" rows="2" placeholder="e.g. Deep scratch on back right corner, initials J.K. engraved on clasp, red keychain attached"><?php echo htmlspecialchars($_POST['hidden_marks']??''); ?></textarea>
    </div>

    <div class="form-group">
        <label>Exact location found <span class="hint">(more specific than public location)</span></label>
        <input type="text" name="hidden_location" placeholder="e.g. Under table 12 near the window, next to a coffee cup" value="<?php echo htmlspecialchars($_POST['hidden_location']??''); ?>">
    </div>

    <div class="form-group">
        <label>Contents of the item <span class="hint">(what is inside right now?)</span></label>
        <textarea name="hidden_contents" rows="3" placeholder="e.g. 4 cards (Visa, Rejsekort, library card, gym card), a receipt from Netto dated 23 Apr, no cash, a small photo of a dog behind one of the cards"><?php echo htmlspecialchars($_POST['hidden_contents']??''); ?></textarea>
    </div>

    <div class="form-group">
        <label>Serial number / IMEI <span class="hint">(electronics only — check Settings or box)</span></label>
        <input type="text" name="hidden_serial" placeholder="e.g. IMEI: 358432109876543 or SN: C02XQ1YMJG5J" value="<?php echo htmlspecialchars($_POST['hidden_serial']??''); ?>">
    </div>

    <div class="form-group">
        <label>Where and when was it bought?</label>
        <input type="text" name="hidden_purchase" placeholder="e.g. Bought at H&M Strøget, Copenhagen, January 2025" value="<?php echo htmlspecialchars($_POST['hidden_purchase']??''); ?>">
    </div>

    <button type="submit" class="btn btn-success btn-block">Submit Report</button>
</form>
</div>
</div>

<script>
let pinFloor = 1;
let selectedPinZone = null;

document.querySelectorAll('.pin-floor-svg').forEach(function(svg) {
    svg.addEventListener('mousemove', function(e) {
        const g = e.target.closest('[data-zone]');
        const tt = document.getElementById('pinMapTooltip');
        if (g) {
            tt.textContent = g.dataset.zone;
            tt.style.left = e.clientX + 'px';
            tt.style.top = (e.clientY - 32) + 'px';
            tt.style.opacity = '1';
        } else { tt.style.opacity = '0'; }
    });
    svg.addEventListener('mouseleave', function() {
        document.getElementById('pinMapTooltip').style.opacity = '0';
    });
});

function switchPinFloor(n) {
    pinFloor = n;
    document.querySelectorAll('.pin-floor-svg').forEach(s => s.style.display = 'none');
    document.getElementById('pf' + n).style.display = 'block';
    [1,2,3].forEach(i => {
        const b = document.getElementById('pf-btn-' + i);
        b.className = 'btn btn-sm ' + (i===n ? 'btn-primary' : 'btn-ghost');
    });
}

function selectPinZone(el) {
    if (!el || !el.dataset) return;
    const zone  = el.dataset.zone;
    const lat   = el.dataset.lat;
    const lng   = el.dataset.lng;
    const floor = pinFloor;

    document.getElementById('latitude').value  = lat;
    document.getElementById('longitude').value = lng;
    document.getElementById('locationText').value = zone;
    document.getElementById('pinStatus').textContent = '📍 Pinned: ' + zone + ' · Floor ' + floor;
    document.getElementById('pinStatus').style.color = 'var(--found)';

    const dot   = document.getElementById('pin-dot-' + floor);
    const label = document.getElementById('pin-label-' + floor);
    const rect  = el.querySelector('rect');
    if (dot && rect) {
        const cx = parseFloat(rect.getAttribute('x')) + parseFloat(rect.getAttribute('width'))  / 2;
        const cy = parseFloat(rect.getAttribute('y')) + parseFloat(rect.getAttribute('height')) / 2;
        dot.setAttribute('cx', cx);
        dot.setAttribute('cy', cy);
        label.setAttribute('x', cx);
        label.setAttribute('y', cy - 14);
        label.textContent = zone.split(',')[0];
    }

    if (selectedPinZone) {
        const old = selectedPinZone.querySelector('rect');
        if (old) old.style.filter = '';
    }
    selectedPinZone = el;
    if (rect) {
        rect.style.transition = 'filter .2s';
        rect.style.filter = 'brightness(.80)';
        setTimeout(() => { rect.style.filter = ''; }, 350);
    }
}

window.switchPinFloor = switchPinFloor;
window.selectPinZone  = selectPinZone;

<?php if (!empty($_POST['latitude']) && !empty($_POST['longitude'])): ?>
document.getElementById('pinStatus').textContent = 'Pin placed at: <?php echo htmlspecialchars($_POST['latitude']); ?>, <?php echo htmlspecialchars($_POST['longitude']); ?>';
document.getElementById('pinStatus').style.color = 'var(--found)';
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>