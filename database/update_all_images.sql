USE pcbuilding;

-- ── GPU ──────────────────────────────────────────────────────
UPDATE produits SET image = 'GPU/rtx3060.png'    WHERE nom LIKE '%RTX 3060%';
UPDATE produits SET image = 'GPU/4060ti.png'     WHERE nom LIKE '%4060 Ti%';
UPDATE produits SET image = 'GPU/4070super.png'  WHERE nom LIKE '%4070 Super%';
UPDATE produits SET image = 'GPU/4080super.png'  WHERE nom LIKE '%4080 Super%';
UPDATE produits SET image = 'GPU/4090.png'       WHERE nom LIKE '%4090%';
UPDATE produits SET image = 'GPU/5070ti.png'     WHERE nom LIKE '%5070 Ti%';
UPDATE produits SET image = 'GPU/rx6700xt.png'   WHERE nom LIKE '%6700 XT%';
UPDATE produits SET image = 'GPU/rx7800xt.png'   WHERE nom LIKE '%7800 XT%';
UPDATE produits SET image = 'GPU/rx7900xtx.png'  WHERE nom LIKE '%7900 XTX%';

-- ── CPU ──────────────────────────────────────────────────────
UPDATE produits SET image = 'CPU/ryzen5_5600.png' WHERE nom LIKE '%Ryzen 5 5600%';
UPDATE produits SET image = 'CPU/ryzen5_7600.png' WHERE nom LIKE '%7600X%';
UPDATE produits SET image = 'CPU/ryzen7_5800.png' WHERE nom LIKE '%5800X3D%';
UPDATE produits SET image = 'CPU/ryzen7_7700.png' WHERE nom LIKE '%7700X%';
UPDATE produits SET image = 'CPU/ryzen9_7950.png' WHERE nom LIKE '%7950X%';
UPDATE produits SET image = 'CPU/i5_12th.png'     WHERE nom LIKE '%12400%';
UPDATE produits SET image = 'CPU/i5_13th.png'     WHERE nom LIKE '%13600%';
UPDATE produits SET image = 'CPU/i7_13th.png'     WHERE nom LIKE '%13700%';
UPDATE produits SET image = 'CPU/i9.png'          WHERE nom LIKE '%14900%';

-- ── RAM ──────────────────────────────────────────────────────
UPDATE produits SET image = 'RAM/Corsair_Vengeance.png'    WHERE nom LIKE '%Corsair Vengeance%';
UPDATE produits SET image = 'RAM/kingston.png'             WHERE nom LIKE '%Kingston 8GB%';
UPDATE produits SET image = 'RAM/Gskill.png'               WHERE nom LIKE '%Ripjaws%';
UPDATE produits SET image = 'RAM/hyperx-fury.png'          WHERE nom LIKE '%HyperX%';
UPDATE produits SET image = 'RAM/gskill-trident.png'       WHERE nom LIKE '%Trident Z5%';
UPDATE produits SET image = 'RAM/Kingston_Fury_Beast.png'  WHERE nom LIKE '%Kingston Fury Beast%';
UPDATE produits SET image = 'RAM/Dominator.png'            WHERE nom LIKE '%Dominator%';

-- ── CARTE MÈRE ───────────────────────────────────────────────
UPDATE produits SET image = 'MOTHER_BOARD/asus-tuf-gaming-b550-plus-Photoroom.png'        WHERE nom LIKE '%B550M-Plus%';
UPDATE produits SET image = 'MOTHER_BOARD/msi-mag-b550-tomahawk-Photoroom.png'            WHERE nom LIKE '%B550 Tomahawk%';
UPDATE produits SET image = 'MOTHER_BOARD/gigabyte-b550-aorus-pro-Photoroom.png'          WHERE nom LIKE '%B550 AORUS%';
UPDATE produits SET image = 'MOTHER_BOARD/asus-rog-strix-x670e-f-gaming-wifi-Photoroom.png' WHERE nom LIKE '%X670E-F%';
UPDATE produits SET image = 'MOTHER_BOARD/mpg_x670e_carbon_wifi-Photoroom.png'            WHERE nom LIKE '%X670E Carbon%';
UPDATE produits SET image = 'MOTHER_BOARD/gigabyte-b760m-ds3h-ddr4-Photoroom.png'         WHERE nom LIKE '%B760M%';
UPDATE produits SET image = 'MOTHER_BOARD/msi-z790-gaming-plus-wifi-Photoroom.png'        WHERE nom LIKE '%Z790 Gaming%';
UPDATE produits SET image = 'MOTHER_BOARD/asus-rog-maximus-z790-hero-Photoroom.png'       WHERE nom LIKE '%Z790 Hero%';

-- ── SSD SATA ─────────────────────────────────────────────────
UPDATE produits SET image = 'SSD/samsung-ssd-870-qvo-1tb-Photoroom.png'  WHERE nom LIKE '%870 EVO 1TB%';
UPDATE produits SET image = 'SSD/western-digital-wd-blue-2tb-Photoroom.png' WHERE nom LIKE '%WD Blue 2TB%';
UPDATE produits SET image = 'SSD/kingston-ssd-a400-480gb-Photoroom.png'  WHERE nom LIKE '%A400%';
UPDATE produits SET image = 'SSD/crucial-Photoroom.png'                   WHERE nom LIKE '%MX500%';
UPDATE produits SET image = 'SSD/samsung-870-qvo-4tb-Photoroom.png'      WHERE nom LIKE '%870 QVO 4TB%';

-- ── PSU ──────────────────────────────────────────────────────
UPDATE produits SET image = 'PSU/corsair-rm750x-white-80plus-gold-750w-Photoroom.png' WHERE nom LIKE '%RM750x%';
UPDATE produits SET image = 'PSU/be_quiet-Photoroom.png'                              WHERE nom LIKE '%be quiet%';
UPDATE produits SET image = 'PSU/EVGA-Photoroom.png'                                  WHERE nom LIKE '%EVGA%';
UPDATE produits SET image = 'PSU/seasonic-Photoroom.png'                              WHERE nom LIKE '%Seasonic%';
UPDATE produits SET image = 'PSU/msi-mag-a650bn-80plus-bronze-650w-Photoroom.png'    WHERE nom LIKE '%MAG A650BN%';
UPDATE produits SET image = 'PSU/thermaltake-Photoroom.png'                           WHERE nom LIKE '%Toughpower GX2%';

-- ── BOÎTIER ──────────────────────────────────────────────────
UPDATE produits SET image = 'CASE/nzxt-Photoroom.png'                                      WHERE nom LIKE '%NZXT%';
UPDATE produits SET image = 'CASE/fractal-design-meshify-c-noir-Photoroom.png'             WHERE nom LIKE '%Meshify C%';
UPDATE produits SET image = 'CASE/lian-li-o11-dynamic-evo-rgb-white-Photoroom.png'         WHERE nom LIKE '%O11 Dynamic%';
UPDATE produits SET image = 'CASE/corsair-4000d-airflow-tempered-glass-noir-Photoroom.png' WHERE nom LIKE '%4000D%';
UPDATE produits SET image = 'CASE/phanteks-Photoroom.png'                                   WHERE nom LIKE '%Phanteks%';

-- ── M.2 NVMe ─────────────────────────────────────────────────
UPDATE produits SET image = 'M.2/samsung-ssd-980-pro-m2-pcie-nvme-1tb-Photoroom.png'      WHERE nom LIKE '%980 Pro%';
UPDATE produits SET image = 'M.2/western-digital-ssd-wd-black-sn850x-4-to-Photoroom.png'  WHERE nom LIKE '%SN850X%';
UPDATE produits SET image = 'M.2/firecruda-Photoroom.png'                                   WHERE nom LIKE '%FireCuda 530%';
UPDATE produits SET image = 'M.2/kingston-kc3000-2tb-m2-nvme-Photoroom.png'               WHERE nom LIKE '%KC3000%';
UPDATE produits SET image = 'M.2/crucial-Photoroom.png'                                     WHERE nom LIKE '%P5 Plus%';
UPDATE produits SET image = 'M.2/sabrent-Photoroom.png'                                     WHERE nom LIKE '%Sabrent%';
UPDATE produits SET image = 'M.2/samsung-ssd-990-pro-m2-pcie-nvme-2tb-Photoroom.png'      WHERE nom LIKE '%990 Pro%';
