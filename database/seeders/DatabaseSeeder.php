<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Pbf;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 0. Seed Users (Manager & Kasir)
        User::create([
            'name' => 'Manager Apotek (apt. Ina Medica Pharmacy)',
            'email' => 'manager@apotek.com',
            'role' => 'manager',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Siti Rahmawati (Kasir)',
            'email' => 'kasir@apotek.com',
            'role' => 'kasir',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        // 1. Seed Settings
        Setting::set('pharmacy_name', 'Ina Medica Pharmacy', 'string', 'pharmacy', 'Nama Resmi Apotek');
        Setting::set('pharmacy_address', 'Jl. Raya Kuta No.9, Kuta, Kec. Pujut, Kabupaten Lombok Tengah, NTB', 'string', 'pharmacy', 'Alamat Lengkap Apotek');
        Setting::set('pharmacy_phone', '021-7654321 / 0812-8888-9999', 'string', 'pharmacy', 'Nomor Kontak Apotek');
        Setting::set('default_margin', 20.00, 'number', 'margin', 'Margin Default Apotek (%)');
        Setting::set('default_tax_percent', 0.00, 'number', 'finance', 'Default PPN Faktur (%)');
        Setting::set('selling_price_rounding', 500, 'number', 'finance', 'Aturan Pembulatan Harga Jual Otomatis (Rp)');
        Setting::set('sia_number', 'SIA-440/1234/DISKES/2026', 'string', 'pharmacy', 'Nomor Surat Izin Apotek');
        Setting::set('sipa_number', 'SIPA-19900101/STRA-UI/2026', 'string', 'pharmacy', 'Nomor SIPA Apoteker Pengelola');
        Setting::set('pharmacist_name', 'apt. Ina Medica Pharmacy, S.Farm.', 'string', 'pharmacy', 'Nama Apoteker Pengelola Apotek (APA)');

        // 2. Seed Units
        $unitsData = [
            ['name' => 'Strip', 'short_name' => 'strip'],
            ['name' => 'Box', 'short_name' => 'box'],
            ['name' => 'Botol', 'short_name' => 'btl'],
            ['name' => 'Tablet', 'short_name' => 'tab'],
            ['name' => 'Tube', 'short_name' => 'tube'],
            ['name' => 'Pcs', 'short_name' => 'pcs'],
            ['name' => 'Sachet', 'short_name' => 'sct'],
            ['name' => 'Ampul', 'short_name' => 'amp'],
        ];
        $unitModels = [];
        foreach ($unitsData as $u) {
            $unitModels[$u['name']] = Unit::create($u);
        }

        // 3. Seed Categories with default margins
        $categoriesData = [
            ['name' => 'Obat Bebas', 'slug' => 'obat-bebas', 'default_margin' => 15.00, 'description' => 'Obat bertanda lingkaran hijau, dijual bebas tanpa resep.'],
            ['name' => 'Obat Bebas Terbatas', 'slug' => 'obat-bebas-terbatas', 'default_margin' => 20.00, 'description' => 'Obat bertanda lingkaran biru dengan peringatan khusus P1-P6.'],
            ['name' => 'Obat Keras & Antibiotik', 'slug' => 'obat-keras', 'default_margin' => 25.00, 'description' => 'Obat bertanda lingkaran merah (K), wajib resep dokter.'],
            ['name' => 'Obat Generik', 'slug' => 'obat-generik', 'default_margin' => 15.00, 'description' => 'Obat dengan nama zat aktif resmi.'],
            ['name' => 'Alat Kesehatan & PKRT', 'slug' => 'alkes', 'default_margin' => 30.00, 'description' => 'Perangkat medis, tensimeter, perban, termometer.'],
            ['name' => 'Vitamin & Suplemen', 'slug' => 'vitamin-suplemen', 'default_margin' => 25.00, 'description' => 'Suplemen daya tahan tubuh dan multivitamin.'],
            ['name' => 'Herbal & Jamu', 'slug' => 'herbal-jamu', 'default_margin' => 20.00, 'description' => 'Obat tradisional dan fitofarmaka.'],
        ];
        $categoryModels = [];
        foreach ($categoriesData as $c) {
            $categoryModels[$c['name']] = Category::create($c);
        }

        // 4. Seed PBF (Pedagang Besar Farmasi)
        $pbfsData = [
            [
                'code' => 'PBF-001',
                'name' => 'PT Kimia Farma Trading & Distribution',
                'address' => 'Jl. Budi Utomo No. 1, Jakarta Pusat',
                'phone' => '021-3856234',
                'email' => 'sales.jkt@kftd.co.id',
                'pic' => 'Ahmad Fauzi',
                'npwp' => '01.000.123.4-098.000',
                'payment_term_days' => 30,
                'is_active' => true,
                'notes' => 'Distributor utama produk Kimia Farma dan generik.',
            ],
            [
                'code' => 'PBF-002',
                'name' => 'PT Enseval Putera Megatrading Tbk',
                'address' => 'Kawasan Industri Pulogadung, Jakarta Timur',
                'phone' => '021-4609042',
                'email' => 'order@enseval.com',
                'pic' => 'Dewi Lestari',
                'npwp' => '01.321.456.7-005.000',
                'payment_term_days' => 30,
                'is_active' => true,
                'notes' => 'Distributor resmi produk Kalbe Group dan OTC.',
            ],
            [
                'code' => 'PBF-003',
                'name' => 'PT Mensa Bina Sukses',
                'address' => 'Jl. Pulo Kambing II No. 26, Jakarta Timur',
                'phone' => '021-46823789',
                'email' => 'info@mbs.co.id',
                'pic' => 'Rudi Hermawan',
                'npwp' => '01.888.777.6-012.000',
                'payment_term_days' => 14,
                'is_active' => true,
                'notes' => 'Distributor ethical dan antibiotik.',
            ],
            [
                'code' => 'PBF-004',
                'name' => 'PT Parit Padang Global',
                'address' => 'Jl. Cililitan Besar No. 454, Jakarta Timur',
                'phone' => '021-8092288',
                'email' => 'cs@ppg.co.id',
                'pic' => 'Siti Nurhaliza',
                'npwp' => '01.444.555.6-033.000',
                'payment_term_days' => 45,
                'is_active' => true,
                'notes' => 'Distributor alkes dan multivitamin import.',
            ],
            [
                'code' => 'PBF-005',
                'name' => 'PT Anugrah Argon Medica',
                'address' => 'Titan Center Lt. 3, Bintaro, Tangerang Selatan',
                'phone' => '021-7456789',
                'email' => 'sales@aam.co.id',
                'pic' => 'Bambang Irawan',
                'npwp' => '01.999.000.1-044.000',
                'payment_term_days' => 0, // Cash / COD
                'is_active' => true,
                'notes' => 'Distributor produk Dexa Medica, syarat Cash On Delivery.',
            ],
        ];
        $pbfModels = [];
        foreach ($pbfsData as $p) {
            $pbfModels[$p['code']] = Pbf::create($p);
        }

        // 5. Seed Products (Master Obat)
        $productsData = [
            [
                'code' => 'MED-0001',
                'barcode' => '899123456001',
                'name' => 'Paracetamol 500mg Strip',
                'category_id' => $categoryModels['Obat Bebas']->id,
                'unit_id' => $unitModels['Strip']->id,
                'custom_margin' => null, // mengikuti kategori (15%)
                'last_purchase_price' => 5000,
                'last_hpp' => 5000,
                'selling_price' => 5750,
                'current_stock' => 120,
                'min_stock' => 20,
                'is_active' => true,
                'description' => 'Analgesik dan antipiretik penurun demam serta pereda nyeri.',
            ],
            [
                'code' => 'MED-0002',
                'barcode' => '899123456002',
                'name' => 'Amoxicillin 500mg Box (10 Strip)',
                'category_id' => $categoryModels['Obat Keras & Antibiotik']->id,
                'unit_id' => $unitModels['Box']->id,
                'custom_margin' => null, // mengikuti kategori (25%)
                'last_purchase_price' => 45000,
                'last_hpp' => 45000,
                'selling_price' => 56250,
                'current_stock' => 45,
                'min_stock' => 10,
                'is_active' => true,
                'description' => 'Antibiotik spektrum luas untuk infeksi bakteri.',
            ],
            [
                'code' => 'MED-0003',
                'barcode' => '899123456003',
                'name' => 'Antasida Doen Tablet Kunyah',
                'category_id' => $categoryModels['Obat Bebas']->id,
                'unit_id' => $unitModels['Strip']->id,
                'custom_margin' => 20.00, // Margin khusus obat (20% vs kategori 15%)
                'last_purchase_price' => 4000,
                'last_hpp' => 4000,
                'selling_price' => 4800,
                'current_stock' => 80,
                'min_stock' => 15,
                'is_active' => true,
                'description' => 'Pereda sakit maag dan asam lambung berlebih.',
            ],
            [
                'code' => 'MED-0004',
                'barcode' => '899123456004',
                'name' => 'Cetirizine 10mg Strip',
                'category_id' => $categoryModels['Obat Keras & Antibiotik']->id,
                'unit_id' => $unitModels['Strip']->id,
                'custom_margin' => 30.00, // Margin khusus obat (30% vs kategori 25%)
                'last_purchase_price' => 7000,
                'last_hpp' => 7000,
                'selling_price' => 9100,
                'current_stock' => 60,
                'min_stock' => 15,
                'is_active' => true,
                'description' => 'Antihistamin untuk mengatasi alergi dan gatal-gatal.',
            ],
            [
                'code' => 'MED-0005',
                'barcode' => '899123456005',
                'name' => 'Betadine Antiseptik Solution 60ml',
                'category_id' => $categoryModels['Obat Bebas Terbatas']->id,
                'unit_id' => $unitModels['Botol']->id,
                'custom_margin' => null, // mengikuti kategori (20%)
                'last_purchase_price' => 28000,
                'last_hpp' => 28000,
                'selling_price' => 33600,
                'current_stock' => 25,
                'min_stock' => 5,
                'is_active' => true,
                'description' => 'Antiseptik luka dengan Povidone Iodine 10%.',
            ],
            [
                'code' => 'MED-0006',
                'barcode' => '899123456006',
                'name' => 'Tensimeter Digital Omron HEM-7120',
                'category_id' => $categoryModels['Alat Kesehatan & PKRT']->id,
                'unit_id' => $unitModels['Pcs']->id,
                'custom_margin' => null, // mengikuti kategori (30%)
                'last_purchase_price' => 450000,
                'last_hpp' => 450000,
                'selling_price' => 585000,
                'current_stock' => 8,
                'min_stock' => 2,
                'is_active' => true,
                'description' => 'Alat pengukur tekanan darah digital otomatis pada lengan atas.',
            ],
            [
                'code' => 'MED-0007',
                'barcode' => '899123456007',
                'name' => 'Enervon-C Multivitamin Botol (30 Tablet)',
                'category_id' => $categoryModels['Vitamin & Suplemen']->id,
                'unit_id' => $unitModels['Botol']->id,
                'custom_margin' => null, // mengikuti kategori (25%)
                'last_purchase_price' => 38000,
                'last_hpp' => 38000,
                'selling_price' => 47500,
                'current_stock' => 35,
                'min_stock' => 10,
                'is_active' => true,
                'description' => 'Suplemen vitamin C dan vitamin B kompleks.',
            ],
            [
                'code' => 'MED-0008',
                'barcode' => '899123456008',
                'name' => 'Minyak Kayu Putih Cap Lang 60ml',
                'category_id' => $categoryModels['Herbal & Jamu']->id,
                'unit_id' => $unitModels['Botol']->id,
                'custom_margin' => null, // mengikuti kategori (20%)
                'last_purchase_price' => 22000,
                'last_hpp' => 22000,
                'selling_price' => 26400,
                'current_stock' => 4, // Low stock trigger!
                'min_stock' => 5,
                'is_active' => true,
                'description' => 'Minyak kayu putih alami menghangatkan tubuh.',
            ],
        ];

        $productModels = [];
        foreach ($productsData as $pData) {
            $prod = Product::create($pData);
            $productModels[$prod->code] = $prod;

            // Create initial batches for each product
            ProductBatch::create([
                'product_id' => $prod->id,
                'batch_no' => 'BATCH-'.rand(100000, 999999),
                'expired_date' => Carbon::now()->addMonths(rand(6, 24)),
                'stock' => $prod->current_stock,
                'purchase_price' => $prod->last_purchase_price,
                'hpp' => $prod->last_hpp,
                'selling_price' => $prod->selling_price,
            ]);
        }

        // Add 1 expiring soon batch for demonstration
        ProductBatch::create([
            'product_id' => $productModels['MED-0001']->id,
            'batch_no' => 'BATCH-EXP-NEAR',
            'expired_date' => Carbon::now()->addDays(45), // Mendekati kadaluarsa
            'stock' => 15,
            'purchase_price' => 5000,
            'hpp' => 5000,
            'selling_price' => 5750,
        ]);
        $productModels['MED-0001']->syncStock();

        // 6. Seed Purchases (Faktur Pembelian PBF)
        $purchase1 = Purchase::create([
            'invoice_number' => 'INV/KFTD/2026/08/0101',
            'invoice_date' => Carbon::now()->subDays(10),
            'pbf_id' => $pbfModels['PBF-001']->id,
            'due_date' => Carbon::now()->addDays(20), // 30 hari termin
            'payment_status' => 'unpaid', // Hutang
            'subtotal' => 1250000,
            'discount_amount' => 50000,
            'tax_percent' => 0,
            'tax_amount' => 0,
            'grand_total' => 1200000,
            'notes' => 'Faktur pengadaan obat generik dan paracetamol.',
        ]);

        PurchaseItem::create([
            'purchase_id' => $purchase1->id,
            'product_id' => $productModels['MED-0001']->id,
            'unit_id' => $unitModels['Strip']->id,
            'batch_no' => 'KF-PAR-2026',
            'expired_date' => Carbon::now()->addYears(2),
            'qty' => 100,
            'purchase_price' => 5000,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'tax_percent' => 0,
            'tax_amount' => 0,
            'hpp' => 5000,
            'margin_percent' => 15.00,
            'selling_price' => 5750,
            'subtotal' => 500000,
        ]);

        PurchaseItem::create([
            'purchase_id' => $purchase1->id,
            'product_id' => $productModels['MED-0004']->id,
            'unit_id' => $unitModels['Strip']->id,
            'batch_no' => 'KF-CET-2026',
            'expired_date' => Carbon::now()->addYears(2),
            'qty' => 50,
            'purchase_price' => 7000,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'tax_percent' => 0,
            'tax_amount' => 0,
            'hpp' => 7000,
            'margin_percent' => 30.00,
            'selling_price' => 9100,
            'subtotal' => 350000,
        ]);

        // Purchase 2 (Paid)
        $purchase2 = Purchase::create([
            'invoice_number' => 'INV/ENSEVAL/2026/08/0202',
            'invoice_date' => Carbon::now()->subDays(15),
            'pbf_id' => $pbfModels['PBF-002']->id,
            'due_date' => Carbon::now()->addDays(15),
            'payment_status' => 'paid',
            'subtotal' => 2250000,
            'discount_amount' => 0,
            'tax_percent' => 0,
            'tax_amount' => 0,
            'grand_total' => 2250000,
            'notes' => 'Faktur Kalbe OTC & Amoxicillin.',
        ]);

        // 7. Seed Sales Transactions (Kasir POS)
        // Sale 1
        $sale1 = Sale::create([
            'receipt_number' => 'TRX-20260830-0001',
            'transaction_date' => Carbon::now()->subDays(1)->setTime(10, 15),
            'customer_name' => 'Ibu Rahayu',
            'total_amount' => 45500,
            'total_hpp' => 35000,
            'gross_profit' => 10500,
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'change_amount' => 4500,
            'notes' => 'Pembelian obat flu dan demam keluarga.',
        ]);

        SaleItem::create([
            'sale_id' => $sale1->id,
            'product_id' => $productModels['MED-0001']->id,
            'product_batch_id' => null,
            'qty' => 2,
            'price' => 5750,
            'hpp' => 5000,
            'discount_amount' => 0,
            'subtotal' => 11500,
            'subtotal_hpp' => 10000,
            'subtotal_profit' => 1500,
        ]);

        SaleItem::create([
            'sale_id' => $sale1->id,
            'product_id' => $productModels['MED-0005']->id,
            'product_batch_id' => null,
            'qty' => 1,
            'price' => 34000,
            'hpp' => 25000,
            'discount_amount' => 0,
            'subtotal' => 34000,
            'subtotal_hpp' => 25000,
            'subtotal_profit' => 9000,
        ]);

        // Sale 2
        $sale2 = Sale::create([
            'receipt_number' => 'TRX-20260831-0002',
            'transaction_date' => Carbon::now()->setTime(14, 30),
            'customer_name' => 'Bapak Hendra',
            'total_amount' => 632500,
            'total_hpp' => 488000,
            'gross_profit' => 144500,
            'discount_amount' => 0,
            'payment_method' => 'qris',
            'paid_amount' => 632500,
            'change_amount' => 0,
            'notes' => 'Tensimeter dan vitamin.',
        ]);

        SaleItem::create([
            'sale_id' => $sale2->id,
            'product_id' => $productModels['MED-0006']->id,
            'product_batch_id' => null,
            'qty' => 1,
            'price' => 585000,
            'hpp' => 450000,
            'discount_amount' => 0,
            'subtotal' => 585000,
            'subtotal_hpp' => 450000,
            'subtotal_profit' => 135000,
        ]);

        SaleItem::create([
            'sale_id' => $sale2->id,
            'product_id' => $productModels['MED-0007']->id,
            'product_batch_id' => null,
            'qty' => 1,
            'price' => 47500,
            'hpp' => 38000,
            'discount_amount' => 0,
            'subtotal' => 47500,
            'subtotal_hpp' => 38000,
            'subtotal_profit' => 9500,
        ]);

        // 8. Seed Expenses (Fixed Costs & Operational Costs for P&L and BEP)
        $expenses = [
            // Fixed Costs
            [
                'expense_date' => Carbon::now()->startOfMonth()->addDays(1),
                'type' => 'fixed',
                'category' => 'Sewa Bangunan & Ruko',
                'title' => 'Pembayaran Biaya Sewa Bangunan Apotek Bulan Ini',
                'amount' => 6500000,
                'notes' => 'Kuitansi Sewa #08/2026',
            ],
            [
                'expense_date' => Carbon::now()->startOfMonth()->addDays(5),
                'type' => 'fixed',
                'category' => 'Gaji Apoteker & Karyawan',
                'title' => 'Gaji Pokok Apoteker Pengelola dan Asisten Apoteker',
                'amount' => 7500000,
                'notes' => 'Payroll bulan berjalan',
            ],
            [
                'expense_date' => Carbon::now()->startOfMonth()->addDays(2),
                'type' => 'fixed',
                'category' => 'Langganan Software & Internet',
                'title' => 'Internet Dedicated & Cloud Hosting Apotek',
                'amount' => 600000,
                'notes' => 'Invoice Biznet & Cloud',
            ],
            // Operational Costs
            [
                'expense_date' => Carbon::now()->startOfMonth()->addDays(7),
                'type' => 'operational',
                'category' => 'Listrik & Air (PLN & PDAM)',
                'title' => 'Tagihan Listrik AC Ruang Obat & Air Apotek',
                'amount' => 1250000,
                'notes' => 'Token PLN',
            ],
            [
                'expense_date' => Carbon::now()->startOfMonth()->addDays(10),
                'type' => 'operational',
                'category' => 'Kemasan & Plastik Klip Resep',
                'title' => 'Pembelian Kantong Plastik Obat, Klip Resep & Label Etiket',
                'amount' => 450000,
                'notes' => '50 pack plastik klip',
            ],
            [
                'expense_date' => Carbon::now()->startOfMonth()->addDays(12),
                'type' => 'operational',
                'category' => 'Kebersihan & ATK Kasir',
                'title' => 'Kertas Struk Kasir Termal & Perlengkapan Sanitasi Toko',
                'amount' => 300000,
                'notes' => 'Roll struk 58mm',
            ],
        ];

        foreach ($expenses as $exp) {
            Expense::create($exp);
        }
    }
}
