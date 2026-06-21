USE pcbuilding;

UPDATE produits SET image = 'GPU/rtx3060.png'    WHERE nom LIKE '%RTX 3060%';
UPDATE produits SET image = 'GPU/4060ti.png'      WHERE nom LIKE '%4060 Ti%';
UPDATE produits SET image = 'GPU/4070super.png'   WHERE nom LIKE '%4070 Super%';
UPDATE produits SET image = 'GPU/4080super.png'   WHERE nom LIKE '%4080 Super%';
UPDATE produits SET image = 'GPU/4090.png'        WHERE nom LIKE '%4090%';
UPDATE produits SET image = 'GPU/5070ti.png'      WHERE nom LIKE '%5070 Ti%';
UPDATE produits SET image = 'GPU/rx6700xt.png'    WHERE nom LIKE '%6700 XT%';
UPDATE produits SET image = 'GPU/rx7900xtx.png'   WHERE nom LIKE '%7900 XTX%';
