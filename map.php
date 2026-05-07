<?php
$pageTitle = 'Map View';
require_once 'includes/header.php';

$mappedItems = $pdo->query("SELECT i.id,i.title,i.type,i.status,i.category,i.location,i.latitude,i.longitude FROM items i WHERE i.latitude IS NOT NULL AND i.longitude IS NOT NULL AND i.status='open' ORDER BY i.created_at DESC")->fetchAll();
$allItems = $pdo->query("SELECT i.*, u.name AS reporter FROM items i LEFT JOIN users u ON i.user_id=u.id WHERE i.status='open' ORDER BY i.created_at DESC LIMIT 20")->fetchAll();
?>

<div class="page-header">
    <h1>Map View</h1>
    <p>Copenhagen Central Mall — interactive floor plan. Click any zone to see reported items. Switch floors using the buttons below.</p>
</div>

<!-- FLOOR SWITCHER -->
<div style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center;">
    <button class="btn btn-primary btn-sm" onclick="switchFloor(1)" id="btn-f1">Ground Floor</button>
    <button class="btn btn-ghost btn-sm"   onclick="switchFloor(2)" id="btn-f2">Level 1</button>
    <button class="btn btn-ghost btn-sm"   onclick="switchFloor(3)" id="btn-f3">Level B1 — Parking</button>
    <div style="margin-left:auto;font-size:.75rem;color:var(--muted);font-family:sans-serif;display:flex;align-items:center;gap:.5rem;">
        <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#c0392b;"></span>Lost
        <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#1a7a4a;margin-left:6px;"></span>Found
    </div>
</div>

<!-- MAP CONTAINER -->
<div style="border-radius:var(--r);overflow:hidden;border:1px solid var(--border);margin-bottom:1rem;position:relative;background:#ddd9d0;">

    <!-- ===== GROUND FLOOR ===== -->
    <svg class="floor-svg" id="floor1" viewBox="0 0 900 580" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:block;">
        <rect width="900" height="580" fill="#ddd9d0"/>
        <rect x="20" y="20" width="860" height="500" rx="10" fill="#ECEAE5" stroke="#B4B2A9" stroke-width="1"/>
        <rect x="20" y="520" width="860" height="50" rx="6" fill="#C8C5BC" stroke="#999994" stroke-width="0.5"/>
        <text x="450" y="550" text-anchor="middle" font-size="12" font-weight="600" fill="#5F5E5A">▼  MAIN ENTRANCE  ·  GROUND FLOOR</text>
        <rect x="20" y="220" width="860" height="70" fill="#E0DDD6"/>
        <line x1="20" y1="255" x2="880" y2="255" stroke="#C8C5BC" stroke-width="1" stroke-dasharray="8 6"/>
        <rect x="410" y="20" width="80" height="500" fill="#E0DDD6"/>
        <!-- CUSTOMER SERVICE -->
        <g class="ccm-zone" id="z-cs" data-name="Customer Service / Lost &amp; Found Desk" data-type="Service" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="375" y="415" width="150" height="95" rx="6" fill="#C0DD97" stroke="#639922" stroke-width="1"/>
            <text x="450" y="445" text-anchor="middle" font-size="10" font-weight="700" fill="#27500A">CUSTOMER SERVICE</text>
            <text x="450" y="459" text-anchor="middle" font-size="8.5" fill="#3B6D11">Lost &amp; Found Desk</text>
            <text x="450" y="472" text-anchor="middle" font-size="8" fill="#3B6D11">Mon–Sat 10:00–20:00</text>
            <text x="450" y="484" text-anchor="middle" font-size="8" fill="#3B6D11">Sun 11:00–18:00</text>
            <text x="450" y="498" text-anchor="middle" font-size="8" fill="#3B6D11">Ground Floor, Main Entrance</text>
        </g>
        <!-- JEWELLERY -->
        <g class="ccm-zone" id="z-jewellery" data-name="Jewellery Section, Level 1" data-type="Jewellery" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="30" y="30" width="190" height="180" rx="6" fill="#F4C0D1" stroke="#D4537E" stroke-width="0.5"/>
            <text x="125" y="110" text-anchor="middle" font-size="12" font-weight="700" fill="#72243E">JEWELLERY</text>
            <text x="125" y="126" text-anchor="middle" font-size="9" fill="#993556">Section · Level 1</text>
            <rect x="45" y="148" width="70" height="26" rx="3" fill="#F9D8E4" stroke="#D4537E" stroke-width="0.5"/>
            <text x="80" y="165" text-anchor="middle" font-size="8" font-weight="600" fill="#72243E">PANDORA</text>
            <rect x="125" y="148" width="80" height="26" rx="3" fill="#F9D8E4" stroke="#D4537E" stroke-width="0.5"/>
            <text x="165" y="165" text-anchor="middle" font-size="8" font-weight="600" fill="#72243E">SWAROVSKI</text>
        </g>
        <!-- BOOKSHOP -->
        <g class="ccm-zone" id="z-bookshop" data-name="Bookshop" data-type="Books &amp; Stationery" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="230" y="30" width="170" height="180" rx="6" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
            <text x="315" y="118" text-anchor="middle" font-size="12" font-weight="700" fill="#0C447C">BOOKSHOP</text>
            <text x="315" y="134" text-anchor="middle" font-size="9" fill="#185FA5">Books · Stationery · Kindle</text>
        </g>
        <!-- COFFEE SHOP -->
        <g class="ccm-zone" id="z-coffee" data-name="Coffee Shop, Ground Floor" data-type="Food &amp; Dining" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="500" y="30" width="160" height="180" rx="6" fill="#FAC775" stroke="#BA7517" stroke-width="0.5"/>
            <text x="580" y="110" text-anchor="middle" font-size="12" font-weight="700" fill="#412402">COFFEE SHOP</text>
            <text x="580" y="126" text-anchor="middle" font-size="9" fill="#633806">Café · Light Meals</text>
            <rect x="515" y="148" width="62" height="26" rx="3" fill="#FAEEDA" stroke="#BA7517" stroke-width="0.5"/>
            <text x="546" y="165" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">STARBUCKS</text>
            <rect x="585" y="148" width="62" height="26" rx="3" fill="#FAEEDA" stroke="#BA7517" stroke-width="0.5"/>
            <text x="616" y="165" text-anchor="middle" font-size="8" font-weight="600" fill="#412402">ESPRESSO</text>
        </g>
        <!-- FASHION -->
        <g class="ccm-zone" id="z-fashion" data-name="Fashion Zone" data-type="Fashion" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="670" y="30" width="190" height="180" rx="6" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
            <text x="765" y="110" text-anchor="middle" font-size="12" font-weight="700" fill="#0C447C">FASHION</text>
            <text x="765" y="126" text-anchor="middle" font-size="9" fill="#185FA5">Clothing · Accessories</text>
            <rect x="685" y="148" width="62" height="26" rx="3" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="716" y="165" text-anchor="middle" font-size="8" font-weight="600" fill="#0C447C">ZARA</text>
            <rect x="757" y="148" width="62" height="26" rx="3" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="788" y="165" text-anchor="middle" font-size="8" font-weight="600" fill="#0C447C">H&amp;M</text>
        </g>
        <!-- SPORTS ZONE -->
        <g class="ccm-zone" id="z-sports" data-name="Sports Zone, Level 2" data-type="Sports &amp; Outdoors" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="30" y="300" width="370" height="105" rx="6" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
            <text x="215" y="345" text-anchor="middle" font-size="12" font-weight="700" fill="#0C447C">SPORTS ZONE</text>
            <text x="215" y="361" text-anchor="middle" font-size="9" fill="#185FA5">Sports · Outdoors · Fitness</text>
            <rect x="44" y="370" width="62" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="75" y="384" text-anchor="middle" font-size="8" font-weight="600" fill="#0C447C">NIKE</text>
            <rect x="114" y="370" width="66" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="147" y="384" text-anchor="middle" font-size="8" font-weight="600" fill="#0C447C">ADIDAS</text>
            <rect x="188" y="370" width="80" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="228" y="384" text-anchor="middle" font-size="8" font-weight="600" fill="#0C447C">INTERSPORT</text>
            <rect x="276" y="370" width="80" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="316" y="384" text-anchor="middle" font-size="8" font-weight="600" fill="#0C447C">FOOT LOCKER</text>
        </g>
        <!-- BEAUTY -->
        <g class="ccm-zone" id="z-beauty" data-name="Beauty &amp; Cosmetics" data-type="Beauty" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="500" y="300" width="170" height="105" rx="6" fill="#F4C0D1" stroke="#D4537E" stroke-width="0.5"/>
            <text x="585" y="348" text-anchor="middle" font-size="12" font-weight="700" fill="#72243E">BEAUTY</text>
            <text x="585" y="364" text-anchor="middle" font-size="9" fill="#993556">Cosmetics · Skincare</text>
        </g>
        <!-- PHARMACY -->
        <g class="ccm-zone" id="z-pharmacy" data-name="Pharmacy" data-type="Service" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="680" y="300" width="180" height="105" rx="6" fill="#C0DD97" stroke="#639922" stroke-width="0.5"/>
            <text x="770" y="348" text-anchor="middle" font-size="12" font-weight="700" fill="#27500A">PHARMACY</text>
            <text x="770" y="364" text-anchor="middle" font-size="9" fill="#3B6D11">Health &amp; Wellness</text>
        </g>
        <!-- INFO DESK -->
        <g class="ccm-zone" id="z-info" data-name="Information Desk" data-type="Service" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="456" y="233" width="38" height="38" rx="4" fill="#C0DD97" stroke="#639922" stroke-width="0.5"/>
            <text x="475" y="259" text-anchor="middle" font-size="18" fill="#27500A">ℹ</text>
        </g>
        <!-- ESCALATORS -->
        <g class="ccm-zone" id="z-esc-n" data-name="Escalators (North)" data-type="Escalator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="352" y="40" width="48" height="42" rx="4" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="376" y="55" text-anchor="middle" font-size="8" font-weight="600" fill="#444441">ESC</text>
            <text x="376" y="72" text-anchor="middle" font-size="14" fill="#444441">⬆</text>
        </g>
        <g class="ccm-zone" id="z-esc-s" data-name="Escalators (South)" data-type="Escalator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="352" y="420" width="48" height="42" rx="4" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="376" y="435" text-anchor="middle" font-size="8" font-weight="600" fill="#444441">ESC</text>
            <text x="376" y="452" text-anchor="middle" font-size="14" fill="#444441">⬆</text>
        </g>
        <!-- ELEVATOR -->
        <g class="ccm-zone" id="z-lift" data-name="Elevator Bank" data-type="Elevator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="458" y="40" width="42" height="42" rx="4" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="479" y="55" text-anchor="middle" font-size="8" font-weight="600" fill="#444441">ELEV</text>
            <text x="479" y="72" text-anchor="middle" font-size="13" fill="#444441">🛗</text>
        </g>
        <!-- RESTROOMS -->
        <g class="ccm-zone" id="z-rest-w" data-name="Restrooms (West)" data-type="Restroom" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="352" y="233" width="38" height="38" rx="4" fill="#B4B2A9" stroke="#5F5E5A" stroke-width="0.5"/>
            <text x="371" y="259" text-anchor="middle" font-size="18" fill="#2C2C2A">🚻</text>
        </g>
        <g class="ccm-zone" id="z-rest-e" data-name="Restrooms (East)" data-type="Restroom" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="510" y="233" width="38" height="38" rx="4" fill="#B4B2A9" stroke="#5F5E5A" stroke-width="0.5"/>
            <text x="529" y="259" text-anchor="middle" font-size="18" fill="#2C2C2A">🚻</text>
        </g>
        <text x="120" y="14" text-anchor="middle" font-size="9" fill="#888780">WEST WING</text>
        <text x="780" y="14" text-anchor="middle" font-size="9" fill="#888780">EAST WING</text>
        <text x="450" y="14" text-anchor="middle" font-size="9" fill="#888780">CENTRAL ATRIUM</text>
        <circle cx="450" cy="255" r="16" fill="#F1EFE8" stroke="#D3D1C7" stroke-width="0.5"/>
        <text x="450" y="260" text-anchor="middle" font-size="13" fill="#888780">★</text>
        <!-- PHP item pins for ground floor -->
        <?php foreach ($mappedItems as $item):
            $loc = strtolower($item['location'] ?? '');
            $svgX = null; $svgY = null;
            if (strpos($loc,'main entrance') !== false)  { $svgX=450; $svgY=490; }
            elseif (strpos($loc,'jewellery') !== false)  { $svgX=125; $svgY=110; }
            elseif (strpos($loc,'bookshop') !== false)   { $svgX=315; $svgY=118; }
            elseif (strpos($loc,'coffee') !== false)     { $svgX=580; $svgY=110; }
            elseif (strpos($loc,'fashion') !== false)    { $svgX=765; $svgY=110; }
            elseif (strpos($loc,'sports') !== false)     { $svgX=215; $svgY=345; }
            elseif (strpos($loc,'beauty') !== false)     { $svgX=585; $svgY=348; }
            elseif (strpos($loc,'pharmacy') !== false)   { $svgX=770; $svgY=348; }
            if ($svgX === null) continue;
            $color = $item['type']==='lost' ? '#c0392b' : '#1a7a4a';
            $label = htmlspecialchars(mb_strimwidth($item['title'],0,20,'…'));
        ?>
        <a href="/lf/item_detail.php?id=<?php echo $item['id']; ?>">
            <circle cx="<?php echo $svgX; ?>" cy="<?php echo $svgY; ?>" r="9" fill="<?php echo $color; ?>" stroke="#fff" stroke-width="2" opacity="0.92"><title><?php echo $label; ?> (<?php echo $item['type']; ?>)</title></circle>
            <text x="<?php echo $svgX; ?>" y="<?php echo $svgY-14; ?>" text-anchor="middle" font-size="8" fill="<?php echo $color; ?>" font-weight="700" font-family="sans-serif"><?php echo $label; ?></text>
        </a>
        <?php endforeach; ?>
    </svg>

    <!-- ===== LEVEL 1 — FOOD COURT ===== -->
    <svg class="floor-svg" id="floor2" viewBox="0 0 900 580" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:none;">
        <rect width="900" height="580" fill="#ddd9d0"/>
        <rect x="20" y="20" width="860" height="540" rx="10" fill="#ECEAE5" stroke="#B4B2A9" stroke-width="1"/>
        <rect x="20" y="220" width="860" height="70" fill="#E0DDD6"/>
        <line x1="20" y1="255" x2="880" y2="255" stroke="#C8C5BC" stroke-width="1" stroke-dasharray="8 6"/>
        <rect x="410" y="20" width="80" height="540" fill="#E0DDD6"/>
        <!-- FOOD COURT -->
        <g class="ccm-zone" id="z-foodcourt" data-name="Food Court, Level 1" data-type="Food &amp; Dining" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="30" y="300" width="370" height="230" rx="6" fill="#FAEEDA" stroke="#BA7517" stroke-width="1"/>
            <text x="215" y="375" text-anchor="middle" font-size="14" font-weight="700" fill="#633806">🍽  FOOD COURT</text>
            <text x="215" y="393" text-anchor="middle" font-size="10" fill="#854F0B">Level 1 · Seating 400+</text>
            <rect x="44" y="408" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="74" y="426" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">SUSHI BAR</text>
            <rect x="112" y="408" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="142" y="426" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">PIZZA</text>
            <rect x="180" y="408" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="210" y="426" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">BURGERS</text>
            <rect x="248" y="408" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="278" y="426" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">NOODLES</text>
            <rect x="44" y="444" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="74" y="462" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">TACOS</text>
            <rect x="112" y="444" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="142" y="462" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">KEBAB</text>
            <rect x="180" y="444" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="210" y="462" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">RAMEN</text>
            <rect x="248" y="444" width="60" height="28" rx="3" fill="#FAC775" stroke="#EF9F27" stroke-width="0.5"/>
            <text x="278" y="462" text-anchor="middle" font-size="8.5" font-weight="600" fill="#412402">SALADS</text>
        </g>
        <!-- VENDING MACHINES -->
        <g class="ccm-zone" id="z-vending" data-name="Vending Machines Area, Near Food Area" data-type="Facility" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="500" y="420" width="170" height="110" rx="6" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="585" y="465" text-anchor="middle" font-size="11" font-weight="700" fill="#444441">VENDING</text>
            <text x="585" y="481" text-anchor="middle" font-size="9" fill="#5F5E5A">Machines · Level 2</text>
            <rect x="516" y="494" width="28" height="16" rx="2" fill="#B4B2A9" stroke="#888780" stroke-width="0.5"/>
            <rect x="552" y="494" width="28" height="16" rx="2" fill="#B4B2A9" stroke="#888780" stroke-width="0.5"/>
            <rect x="588" y="494" width="28" height="16" rx="2" fill="#B4B2A9" stroke="#888780" stroke-width="0.5"/>
            <rect x="624" y="494" width="28" height="16" rx="2" fill="#B4B2A9" stroke="#888780" stroke-width="0.5"/>
        </g>
        <!-- HOME GOODS -->
        <g class="ccm-zone" id="z-homegoods" data-name="Home Goods &amp; Decor" data-type="Home" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="500" y="300" width="360" height="112" rx="6" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
            <text x="680" y="352" text-anchor="middle" font-size="12" font-weight="700" fill="#0C447C">HOME GOODS &amp; DÉCOR</text>
            <text x="680" y="368" text-anchor="middle" font-size="9" fill="#185FA5">Furniture · Kitchenware · Textiles</text>
            <rect x="514" y="378" width="80" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="554" y="392" text-anchor="middle" font-size="7.5" font-weight="600" fill="#042C53">WILLIAMS SONOMA</text>
            <rect x="604" y="378" width="70" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="639" y="392" text-anchor="middle" font-size="7.5" font-weight="600" fill="#042C53">POTTERY BARN</text>
            <rect x="684" y="378" width="70" height="22" rx="2" fill="#D4E8FB" stroke="#378ADD" stroke-width="0.5"/>
            <text x="719" y="392" text-anchor="middle" font-size="7.5" font-weight="600" fill="#042C53">CRATE &amp; BARREL</text>
        </g>
        <!-- TOP STORES L1 -->
        <g class="ccm-zone" id="z-elec-l1" data-name="Electronics Store" data-type="Electronics" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="30" y="30" width="190" height="180" rx="6" fill="#B5D4F4" stroke="#378ADD" stroke-width="0.5"/>
            <text x="125" y="115" text-anchor="middle" font-size="12" font-weight="700" fill="#0C447C">ELECTRONICS</text>
            <text x="125" y="131" text-anchor="middle" font-size="9" fill="#185FA5">Tech · Gadgets</text>
        </g>
        <g class="ccm-zone" id="z-shakeshack" data-name="Shake Shack Restaurant" data-type="Food &amp; Dining" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="500" y="30" width="170" height="180" rx="6" fill="#FAC775" stroke="#BA7517" stroke-width="0.5"/>
            <text x="585" y="115" text-anchor="middle" font-size="12" font-weight="700" fill="#412402">SHAKE SHACK</text>
            <text x="585" y="131" text-anchor="middle" font-size="9" fill="#633806">Sit-down Restaurant</text>
        </g>
        <g class="ccm-zone" id="z-cheesecake" data-name="Cheesecake Factory" data-type="Food &amp; Dining" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="680" y="30" width="180" height="180" rx="6" fill="#FAC775" stroke="#BA7517" stroke-width="0.5"/>
            <text x="770" y="112" text-anchor="middle" font-size="11" font-weight="700" fill="#412402">CHEESECAKE</text>
            <text x="770" y="128" text-anchor="middle" font-size="11" font-weight="700" fill="#412402">FACTORY</text>
            <text x="770" y="145" text-anchor="middle" font-size="9" fill="#633806">Fine Casual · Bar</text>
        </g>
        <!-- Facilities L1 -->
        <g class="ccm-zone" id="z-esc-l1" data-name="Escalators" data-type="Escalator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="352" y="40" width="48" height="42" rx="4" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="376" y="55" text-anchor="middle" font-size="8" font-weight="600" fill="#444441">ESC</text>
            <text x="376" y="72" text-anchor="middle" font-size="14" fill="#444441">⬆</text>
        </g>
        <g class="ccm-zone" id="z-lift-l1" data-name="Elevator Bank" data-type="Elevator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="458" y="40" width="42" height="42" rx="4" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="479" y="55" text-anchor="middle" font-size="8" font-weight="600" fill="#444441">ELEV</text>
            <text x="479" y="72" text-anchor="middle" font-size="13" fill="#444441">🛗</text>
        </g>
        <g class="ccm-zone" id="z-rest-l1-wc" data-name="Restrooms" data-type="Restroom" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="352" y="233" width="38" height="38" rx="4" fill="#B4B2A9" stroke="#5F5E5A" stroke-width="0.5"/>
            <text x="371" y="259" text-anchor="middle" font-size="18" fill="#2C2C2A">🚻</text>
        </g>
        <text x="450" y="14" text-anchor="middle" font-size="9" fill="#888780">LEVEL 1 — FOOD &amp; DINING</text>
        <circle cx="450" cy="255" r="16" fill="#F1EFE8" stroke="#D3D1C7" stroke-width="0.5"/>
        <text x="450" y="260" text-anchor="middle" font-size="13" fill="#888780">★</text>
        <!-- PHP item pins for level 1 -->
        <?php foreach ($mappedItems as $item):
            $loc = strtolower($item['location'] ?? '');
            $svgX = null; $svgY = null;
            if (strpos($loc,'food court') !== false)  { $svgX=215; $svgY=375; }
            elseif (strpos($loc,'vending') !== false) { $svgX=585; $svgY=465; }
            if ($svgX === null) continue;
            $color = $item['type']==='lost' ? '#c0392b' : '#1a7a4a';
            $label = htmlspecialchars(mb_strimwidth($item['title'],0,20,'…'));
        ?>
        <a href="/lf/item_detail.php?id=<?php echo $item['id']; ?>">
            <circle cx="<?php echo $svgX; ?>" cy="<?php echo $svgY; ?>" r="9" fill="<?php echo $color; ?>" stroke="#fff" stroke-width="2" opacity="0.92"><title><?php echo $label; ?> (<?php echo $item['type']; ?>)</title></circle>
            <text x="<?php echo $svgX; ?>" y="<?php echo $svgY-14; ?>" text-anchor="middle" font-size="8" fill="<?php echo $color; ?>" font-weight="700" font-family="sans-serif"><?php echo $label; ?></text>
        </a>
        <?php endforeach; ?>
    </svg>

    <!-- ===== LEVEL B1 — PARKING ===== -->
    <svg class="floor-svg" id="floor3" viewBox="0 0 900 580" xmlns="http://www.w3.org/2000/svg" style="width:100%;display:none;">
        <rect width="900" height="580" fill="#C8C5BC"/>
        <rect x="20" y="20" width="860" height="540" rx="10" fill="#D0CCC4" stroke="#999994" stroke-width="1"/>
        <rect x="20" y="68" width="860" height="12" fill="#B4B2A9" rx="2"/>
        <text x="450" y="78" text-anchor="middle" font-size="8" fill="#5F5E5A">LANE A →</text>
        <rect x="20" y="158" width="860" height="12" fill="#B4B2A9" rx="2"/>
        <text x="450" y="168" text-anchor="middle" font-size="8" fill="#5F5E5A">← LANE B</text>
        <rect x="20" y="248" width="860" height="12" fill="#B4B2A9" rx="2"/>
        <text x="450" y="258" text-anchor="middle" font-size="8" fill="#5F5E5A">LANE C →</text>
        <rect x="20" y="338" width="860" height="12" fill="#B4B2A9" rx="2"/>
        <text x="450" y="348" text-anchor="middle" font-size="8" fill="#5F5E5A">← LANE D</text>
        <rect x="20" y="428" width="860" height="12" fill="#B4B2A9" rx="2"/>
        <text x="450" y="438" text-anchor="middle" font-size="8" fill="#5F5E5A">LANE E →</text>
        <!-- Bays A -->
        <rect x="30" y="82" width="840" height="70" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
        <?php for($x=100;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="82" x2="<?php echo $x;?>" y2="152" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
        <!-- Bays B -->
        <rect x="30" y="172" width="840" height="70" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
        <?php for($x=100;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="172" x2="<?php echo $x;?>" y2="242" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
        <!-- Bays C -->
        <rect x="30" y="262" width="840" height="70" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
        <?php for($x=100;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="262" x2="<?php echo $x;?>" y2="332" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
        <!-- Bays D -->
        <rect x="30" y="352" width="840" height="70" fill="#C0BCB3" stroke="#B4B2A9" stroke-width="0.5"/>
        <?php for($x=100;$x<870;$x+=70): ?><line x1="<?php echo $x;?>" y1="352" x2="<?php echo $x;?>" y2="422" stroke="#B4B2A9" stroke-width="0.5" stroke-dasharray="3 3"/><?php endfor; ?>
        <!-- PARKING LABEL -->
        <g class="ccm-zone" id="z-parking" data-name="Parking Garage Level B1" data-type="Parking" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="250" y="452" width="400" height="80" rx="8" fill="#B8B5AC" stroke="#999994" stroke-width="0.5"/>
            <text x="450" y="490" text-anchor="middle" font-size="14" font-weight="700" fill="#5F5E5A">🅿  PARKING LEVEL B1</text>
            <text x="450" y="508" text-anchor="middle" font-size="10" fill="#888780">400 spaces · EV Charging · Lifts to all floors</text>
        </g>
        <!-- LIFT near trolley bay (B1 east) -->
        <g class="ccm-zone" id="z-lift-b1" data-name="Lift — near Trolley Bay, Level B1" data-type="Elevator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="762" y="452" width="98" height="80" rx="6" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="811" y="480" text-anchor="middle" font-size="10" font-weight="600" fill="#444441">LIFT</text>
            <text x="811" y="497" text-anchor="middle" font-size="20" fill="#444441">🛗</text>
            <text x="811" y="518" text-anchor="middle" font-size="7.5" fill="#5F5E5A">+ Trolley Bay</text>
        </g>
        <!-- LIFT west -->
        <g class="ccm-zone" id="z-lift-b1-w" data-name="Elevator to Ground Floor" data-type="Elevator" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="40" y="452" width="98" height="80" rx="6" fill="#D3D1C7" stroke="#888780" stroke-width="0.5"/>
            <text x="89" y="480" text-anchor="middle" font-size="10" font-weight="600" fill="#444441">LIFT</text>
            <text x="89" y="497" text-anchor="middle" font-size="20" fill="#444441">🛗</text>
            <text x="89" y="518" text-anchor="middle" font-size="7.5" fill="#5F5E5A">All floors</text>
        </g>
        <!-- EV CHARGING -->
        <g class="ccm-zone" id="z-ev" data-name="EV Charging Bays" data-type="Facility" onclick="selectZone(this)" style="cursor:pointer">
            <rect x="148" y="452" width="94" height="36" rx="4" fill="#C0DD97" stroke="#639922" stroke-width="0.5"/>
            <text x="195" y="474" text-anchor="middle" font-size="9" font-weight="600" fill="#27500A"> EV CHARGING</text>
        </g>
        <rect x="40" y="30" width="28" height="28" rx="4" fill="#5F5E5A"/>
        <text x="54" y="49" text-anchor="middle" font-size="14" font-weight="700" fill="#fff">P</text>
        <rect x="832" y="30" width="28" height="28" rx="4" fill="#5F5E5A"/>
        <text x="846" y="49" text-anchor="middle" font-size="14" font-weight="700" fill="#fff">P</text>
        <text x="450" y="50" text-anchor="middle" font-size="12" font-weight="700" fill="#5F5E5A">LEVEL B1 — UNDERGROUND PARKING GARAGE</text>
        <text x="450" y="64" text-anchor="middle" font-size="9" fill="#888780">Lanes A–E · 400 Spaces · Accessible Bays Available</text>
        <!-- PHP item pins for B1 -->
        <?php foreach ($mappedItems as $item):
            $loc = strtolower($item['location'] ?? '');
            $svgX = null; $svgY = null;
            if (strpos($loc,'parking') !== false || strpos($loc,'b1') !== false || strpos($loc,'car park') !== false) { $svgX=450; $svgY=300; }
            if ($svgX === null) continue;
            $color = $item['type']==='lost' ? '#c0392b' : '#1a7a4a';
            $label = htmlspecialchars(mb_strimwidth($item['title'],0,20,'…'));
        ?>
        <a href="/lf/item_detail.php?id=<?php echo $item['id']; ?>">
            <circle cx="<?php echo $svgX; ?>" cy="<?php echo $svgY; ?>" r="9" fill="<?php echo $color; ?>" stroke="#fff" stroke-width="2" opacity="0.92"><title><?php echo $label; ?> (<?php echo $item['type']; ?>)</title></circle>
            <text x="<?php echo $svgX; ?>" y="<?php echo $svgY-14; ?>" text-anchor="middle" font-size="8" fill="<?php echo $color; ?>" font-weight="700" font-family="sans-serif"><?php echo $label; ?></text>
        </a>
        <?php endforeach; ?>
    </svg>

    <!-- TOOLTIP -->
    <div id="mapTooltip" style="position:fixed;background:#1a1a2e;color:#fff;font-size:12px;padding:5px 10px;border-radius:5px;pointer-events:none;opacity:0;transition:opacity .1s;z-index:100;white-space:nowrap;border:1px solid rgba(200,146,42,.4);"></div>
</div>

<!-- ZONE INFO BAR -->
<div id="zoneInfoBar" style="display:none;background:var(--white);border:1px solid var(--border);border-left:4px solid var(--accent);border-radius:var(--r);padding:1rem 1.25rem;margin-bottom:1.5rem;display:none;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
    <div style="flex:1;min-width:160px;">
        <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--muted);margin-bottom:.3rem;">Selected Zone</div>
        <div style="font-size:.9rem;font-weight:700;color:var(--ink);" id="selectedZoneName">—</div>
        <div style="font-size:.75rem;color:var(--muted);margin-top:.15rem;" id="selectedZoneType">—</div>
    </div>
    <div id="zoneItemsDiv" style="flex:3;"></div>
</div>

<script>
let currentFloor = 1;

const zoneItems = {
    'z-jewellery': [
        { type:'lost',  title:'Silver Ladies Watch',         cat:'Jewellery',    date:'23 Apr 2026' },
        { type:'found', title:'Silver Ladies Watch',         cat:'Jewellery',    date:'23 Apr 2026' }
    ],
    'z-bookshop': [
        { type:'lost',  title:'Black Reading Glasses',       cat:'Glasses',      date:'28 Apr 2026' },
        { type:'found', title:'Black Reading Glasses',       cat:'Glasses',      date:'28 Apr 2026' },
        { type:'lost',  title:'Kindle E-reader',             cat:'Electronics',  date:'25 Apr 2026' },
        { type:'found', title:'Kindle E-reader',             cat:'Electronics',  date:'25 Apr 2026' }
    ],
    'z-coffee': [
        { type:'lost',  title:'Navy North Face Jacket',      cat:'Clothing',     date:'27 Apr 2026' },
        { type:'found', title:'Navy North Face Jacket',      cat:'Clothing',     date:'27 Apr 2026' }
    ],
    'z-sports': [
        { type:'lost',  title:'iPhone 14 Pro Black',         cat:'Phone',        date:'26 Apr 2026' },
        { type:'found', title:'iPhone 14 Pro Black',         cat:'Phone',        date:'26 Apr 2026' }
    ],
    'z-cs': [
        { type:'found', title:'All approved items collected here', cat:'Various', date:'Ongoing' }
    ],
    'z-foodcourt': [
        { type:'lost',  title:'Brown Leather Wallet',        cat:'Wallet/Purse', date:'27 Apr 2026' },
        { type:'found', title:'Brown Leather Wallet',        cat:'Wallet/Purse', date:'27 Apr 2026' },
        { type:'lost',  title:'Grey Nike Backpack',          cat:'Bag/Backpack', date:'24 Apr 2026' },
        { type:'found', title:'Grey Nike Backpack',          cat:'Bag/Backpack', date:'24 Apr 2026' }
    ],
    'z-vending': [
        { type:'lost',  title:'Student ID & Library Card',   cat:'ID/Documents', date:'26 Apr 2026' },
        { type:'found', title:'Student ID & Library Card',   cat:'ID/Documents', date:'26 Apr 2026' }
    ],
    'z-parking': [
        { type:'lost',  title:'Blue Nokia Phone',            cat:'Phone',        date:'20 Apr 2026' },
        { type:'lost',  title:'Car & House Keys (VW)',       cat:'Keys',         date:'25 Apr 2026' },
        { type:'found', title:'Car & House Keys (VW)',       cat:'Keys',         date:'25 Apr 2026' }
    ],
    'z-lift-b1': [
        { type:'lost',  title:'Car & House Keys (VW)',       cat:'Keys',         date:'25 Apr 2026' }
    ]
};

function switchFloor(n) {
    currentFloor = n;
    document.querySelectorAll('.floor-svg').forEach(s => s.style.display = 'none');
    document.getElementById('floor' + n).style.display = 'block';
    [1,2,3].forEach(i => {
        const b = document.getElementById('btn-f' + i);
        b.className = 'btn btn-sm ' + (i===n ? 'btn-primary' : 'btn-ghost');
    });
    document.getElementById('zoneInfoBar').style.display = 'none';
    attachListeners(n);
}

function attachListeners(n) {
    const svg = document.getElementById('floor' + n);
    svg.removeEventListener('mousemove', onHover);
    svg.addEventListener('mousemove', onHover);
    svg.removeEventListener('mouseleave', onLeave);
    svg.addEventListener('mouseleave', onLeave);
}

function onHover(evt) {
    const g = evt.target.closest('[data-name]');
    const tt = document.getElementById('mapTooltip');
    if (g && g.dataset.name) {
        tt.textContent = g.dataset.name;
        tt.style.left = evt.clientX + 'px';
        tt.style.top = (evt.clientY - 36) + 'px';
        tt.style.opacity = '1';
    } else { tt.style.opacity = '0'; }
}

function onLeave() { document.getElementById('mapTooltip').style.opacity = '0'; }

function selectZone(el) {
    if (!el || !el.dataset) return;
    document.getElementById('selectedZoneName').textContent = el.dataset.name || '—';
    document.getElementById('selectedZoneType').textContent = el.dataset.type || '—';
    const items = zoneItems[el.id] || [];
    const div = document.getElementById('zoneItemsDiv');
    if (items.length === 0) {
        div.innerHTML = '<span style="font-size:.72rem;color:var(--muted);">No items reported at this zone.</span>';
    } else {
        div.innerHTML = '<div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--muted);margin-bottom:.5rem;">Items reported here</div>' +
            items.map(item =>
                '<span style="display:inline-flex;align-items:center;gap:.3rem;background:var(--surface);border:1px solid var(--border);border-radius:3px;padding:3px 8px;font-size:.7rem;margin-right:.3rem;margin-bottom:.3rem;">' +
                '<span style="font-size:.58rem;font-weight:700;color:' + (item.type==='lost'?'var(--lost)':'var(--found)') + '">' + item.type.toUpperCase() + '</span>' +
                item.title + ' &middot; ' + item.cat +
                '</span>'
            ).join('');
    }
    document.getElementById('zoneInfoBar').style.display = 'flex';
    const rect = el.querySelector('rect');
    if (rect) {
        rect.style.transition = 'filter .2s';
        rect.style.filter = 'brightness(.82)';
        setTimeout(() => { rect.style.filter = ''; }, 400);
    }
}

window.selectZone = selectZone;
window.switchFloor = switchFloor;
attachListeners(1);
</script>

<!-- ALL ITEMS LIST -->
<div class="section-header">
    <h2>All Open Items (<?php echo count($allItems); ?>)</h2>
    <a href="search.php" class="btn btn-ghost btn-sm">Search &amp; filter</a>
</div>

<?php if (empty($allItems)): ?>
<div class="empty-state">
    <div class="icon">&#128205;</div>
    <h3>No open items</h3>
    <p>Everything has been returned!</p>
</div>
<?php else: ?>
<div class="cards-grid">
    <?php foreach ($allItems as $item): ?>
    <div class="card">
        <div class="card-img">
            <?php if ($item['image'] && file_exists('uploads/' . $item['image'])): ?>
                <img src="/lf/uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="">
            <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#6b7c8d;font-size:.8rem;">No photo</div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:.4rem;margin-bottom:.45rem;flex-wrap:wrap;">
                <span class="badge badge-<?php echo $item['type']; ?>"><?php echo $item['type']; ?></span>
                <?php if ($item['latitude']): ?>
                <span style="font-size:.64rem;color:var(--found);font-weight:600;">Pinned</span>
                <?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
            <div class="card-meta" style="margin:.3rem 0 .5rem;">
                <span><?php echo htmlspecialchars($item['category'] ?? ''); ?></span>
                <span>&middot;</span>
                <span><?php echo htmlspecialchars($item['location'] ?? 'Unknown'); ?></span>
            </div>
            <a href="item_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-ghost btn-sm" style="margin-top:.4rem;">View details</a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>