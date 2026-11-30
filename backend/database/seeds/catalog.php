<?php
// Demonstration catalog. All sellers, prices and keys are fictional.
// Artwork is loaded from Steam's public CDN by app id; the frontend shows a
// generated fallback cover if an image cannot be loaded.

$steam = fn (int $appId, string $file) => "https://cdn.cloudflare.steamstatic.com/steam/apps/{$appId}/{$file}";

// [slug, name, platform, region, genre, developer, year, reference €, popularity, steam app id|null, description]
$products = [
    ['cyberpunk-2077-steam-global', 'Cyberpunk 2077', 'Steam', 'Global', 'RPG', 'CD PROJEKT RED', 2020, 59.99, 980, 1091500,
        'An open-world action-adventure set in Night City, a megalopolis obsessed with power, glamour and body modification. Play as V, a mercenary outlaw going after a one-of-a-kind implant that is the key to immortality.'],
    ['the-witcher-3-wild-hunt-goty-steam-europe', 'The Witcher 3: Wild Hunt GOTY Edition', 'Steam', 'Europe', 'RPG', 'CD PROJEKT RED', 2015, 49.99, 940, 292030,
        'Become Geralt of Rivia, a professional monster slayer, and search for the child of prophecy in a vast open world. The Game of the Year Edition includes both expansions: Hearts of Stone and Blood and Wine.'],
    ['the-witcher-3-wild-hunt-goty-gog-global', 'The Witcher 3: Wild Hunt GOTY Edition', 'GOG', 'Global', 'RPG', 'CD PROJEKT RED', 2015, 49.99, 610, 292030,
        'DRM-free GOG edition of the award-winning RPG. Hunt monsters, make choices that matter and explore the Northern Kingdoms, including both story expansions.'],
    ['red-dead-redemption-2-steam-global', 'Red Dead Redemption 2', 'Steam', 'Global', 'Action', 'Rockstar Games', 2019, 59.99, 900, 1174180,
        'America, 1899. Arthur Morgan and the Van der Linde gang are outlaws on the run. An epic tale of life in America at the dawn of the modern age, with a huge living open world.'],
    ['red-dead-redemption-2-xbox-north-america', 'Red Dead Redemption 2', 'Xbox Live', 'North America', 'Action', 'Rockstar Games', 2018, 59.99, 520, 1174180,
        'Xbox key for Red Dead Redemption 2. Ride across a stunning open world as outlaw Arthur Morgan. Redeemable on accounts registered in North America.'],
    ['grand-theft-auto-v-premium-steam-global', 'Grand Theft Auto V: Premium Edition', 'Steam', 'Global', 'Action', 'Rockstar Games', 2015, 29.99, 960, 271590,
        'Explore Los Santos and Blaine County in the ultimate GTA V experience. Includes the complete story mode, GTA Online and the Criminal Enterprise Starter Pack.'],
    ['elden-ring-steam-global', 'Elden Ring', 'Steam', 'Global', 'RPG', 'FromSoftware', 2022, 59.99, 950, 1245620,
        'Rise, Tarnished, and be guided by grace to brandish the power of the Elden Ring. A vast fantasy world created by Hidetaka Miyazaki and George R. R. Martin.'],
    ['elden-ring-psn-europe', 'Elden Ring', 'PlayStation Network', 'Europe', 'RPG', 'FromSoftware', 2022, 69.99, 480, 1245620,
        'PlayStation key for Elden Ring. Explore the Lands Between in FromSoftware\'s acclaimed open-world action RPG. Redeemable on European PSN accounts.'],
    ['hogwarts-legacy-steam-europe', 'Hogwarts Legacy', 'Steam', 'Europe', 'RPG', 'Avalanche Software', 2023, 59.99, 870, 990080,
        'Experience Hogwarts in the 1800s. Attend classes, brew potions, master spells and uncover the truth about an ancient secret that threatens the wizarding world.'],
    ['hogwarts-legacy-xbox-global', 'Hogwarts Legacy', 'Xbox Live', 'Global', 'RPG', 'Avalanche Software', 2023, 69.99, 450, 990080,
        'Xbox Series X|S key for Hogwarts Legacy. Live the unwritten life of a student at Hogwarts School of Witchcraft and Wizardry.'],
    ['minecraft-java-bedrock-pc-global', 'Minecraft: Java & Bedrock Edition', 'Microsoft Store', 'Global', 'Sandbox', 'Mojang Studios', 2011, 29.99, 990, null,
        'Build, explore and survive in an infinite world of blocks. Includes both Minecraft: Java Edition and Minecraft for Windows with cross-play.'],
    ['forza-horizon-5-steam-global', 'Forza Horizon 5', 'Steam', 'Global', 'Racing', 'Playground Games', 2021, 59.99, 760, 1551360,
        'Explore the vibrant open world landscapes of Mexico with limitless, fun driving action in hundreds of the world\'s greatest cars.'],
    ['baldurs-gate-3-steam-global', 'Baldur\'s Gate 3', 'Steam', 'Global', 'RPG', 'Larian Studios', 2023, 59.99, 970, 1086940,
        'Gather your party and return to the Forgotten Realms in a tale of fellowship and betrayal, sacrifice and survival, and the lure of absolute power.'],
    ['god-of-war-steam-global', 'God of War', 'Steam', 'Global', 'Action', 'Santa Monica Studio', 2022, 49.99, 800, 1593500,
        'Kratos now lives as a man in the realm of Norse gods and monsters. He must fight to survive and teach his son to do the same.'],
    ['resident-evil-4-steam-global', 'Resident Evil 4', 'Steam', 'Global', 'Horror', 'Capcom', 2023, 39.99, 780, 2050650,
        'Survival is just the beginning. Leon S. Kennedy is sent to rescue the president\'s kidnapped daughter in a reimagining of the 2005 classic.'],
    ['stardew-valley-steam-global', 'Stardew Valley', 'Steam', 'Global', 'Simulation', 'ConcernedApe', 2016, 13.99, 880, 413150,
        'You\'ve inherited your grandfather\'s old farm plot. Armed with hand-me-down tools and a few coins, you set out to begin your new life.'],
    ['hollow-knight-steam-global', 'Hollow Knight', 'Steam', 'Global', 'Platformer', 'Team Cherry', 2017, 14.79, 820, 367520,
        'Forge your own path in Hollow Knight, an epic action adventure through a vast ruined kingdom of insects and heroes.'],
    ['hollow-knight-nintendo-europe', 'Hollow Knight', 'Nintendo eShop', 'Europe', 'Platformer', 'Team Cherry', 2018, 14.99, 400, 367520,
        'Nintendo Switch download code for Hollow Knight. Explore twisting caverns and battle tainted creatures on the go.'],
    ['hades-steam-global', 'Hades', 'Steam', 'Global', 'Roguelike', 'Supergiant Games', 2020, 24.50, 790, 1145360,
        'Defy the god of the dead as you hack and slash out of the Underworld in this rogue-like dungeon crawler from the creators of Bastion.'],
    ['doom-eternal-steam-global', 'DOOM Eternal', 'Steam', 'Global', 'Shooter', 'id Software', 2020, 39.99, 700, 782330,
        'Hell\'s armies have invaded Earth. Become the Slayer in an epic single-player campaign to conquer demons across dimensions.'],
    ['sekiro-shadows-die-twice-steam-global', 'Sekiro: Shadows Die Twice', 'Steam', 'Global', 'Action', 'FromSoftware', 2019, 59.99, 690, 814380,
        'Carve your own clever path to vengeance in this award-winning adventure set in late 1500s Sengoku Japan.'],
    ['terraria-steam-global', 'Terraria', 'Steam', 'Global', 'Sandbox', 'Re-Logic', 2011, 9.99, 850, 105600,
        'Dig, fight, explore, build! Nothing is impossible in this action-packed adventure game.'],
    ['portal-2-steam-global', 'Portal 2', 'Steam', 'Global', 'Puzzle', 'Valve', 2011, 9.99, 640, 620,
        'The sequel to the acclaimed Portal, with a co-op mode, new characters and mind-bending test chambers.'],
    ['it-takes-two-ea-app-global', 'It Takes Two', 'EA App', 'Global', 'Adventure', 'Hazelight Studios', 2021, 39.99, 660, 1426210,
        'Embark on the craziest journey of your life in a genre-bending platform adventure created purely for co-op.'],
    ['lies-of-p-steam-global', 'Lies of P', 'Steam', 'Global', 'Action', 'Round8 Studio', 2023, 59.99, 580, 1627720,
        'A thrilling souls-like that takes the story of Pinocchio, turns it on its head, and sets it against the darkly elegant backdrop of the Belle Epoque era.'],
    ['monster-hunter-world-steam-global', 'Monster Hunter: World', 'Steam', 'Global', 'Action', 'Capcom', 2018, 29.99, 620, 582010,
        'Take on the role of a hunter and slay ferocious monsters in a living, breathing ecosystem.'],
    ['ghost-of-tsushima-directors-cut-steam-global', 'Ghost of Tsushima Director\'s Cut', 'Steam', 'Global', 'Action', 'Sucker Punch', 2024, 59.99, 740, 2215430,
        'In the late 13th century the Mongol empire invades Tsushima. Jin Sakai must set aside his traditions and forge a new path, the path of the Ghost.'],
    ['marvels-spider-man-remastered-steam-global', 'Marvel\'s Spider-Man Remastered', 'Steam', 'Global', 'Action', 'Insomniac Games', 2022, 59.99, 720, 1817070,
        'An experienced Peter Parker fights big crime and iconic villains in Marvel\'s New York.'],
    ['sea-of-thieves-xbox-global', 'Sea of Thieves', 'Xbox Live', 'Global', 'Adventure', 'Rare', 2018, 39.99, 560, 1172620,
        'A smash-hit pirate adventure. Sail, fight, explore and loot with your crew in a shared world.'],
    ['dying-light-2-stay-human-steam-europe', 'Dying Light 2 Stay Human', 'Steam', 'Europe', 'Horror', 'Techland', 2022, 49.99, 540, 534380,
        'Over twenty years ago the virus won. Explore the last large human settlement using parkour and make choices that shape the city.'],
    ['starfield-steam-global', 'Starfield', 'Steam', 'Global', 'RPG', 'Bethesda Game Studios', 2023, 69.99, 600, 1716740,
        'The first new universe in over 25 years from Bethesda Game Studios. Create any character you want and explore with unparalleled freedom.'],
    ['cities-skylines-ii-steam-global', 'Cities: Skylines II', 'Steam', 'Global', 'Simulation', 'Colossal Order', 2023, 49.99, 470, 949230,
        'Raise a city from the ground up and transform it into the thriving metropolis only you can imagine.'],
];

$sellers = [
    ['GameKeys Direct', 4.9, 'Lithuania'],
    ['DigitalPlanet', 4.7, 'Germany'],
    ['KeyMarket', 4.5, 'Poland'],
    ['PixelTrade', 4.3, 'Netherlands'],
    ['NovaKeys', 4.8, 'Sweden'],
];

// Each product gets offers from several sellers. The multiplier makes prices
// different per seller (fictional demo prices).
$priceMultipliers = [0.42, 0.48, 0.55, 0.61, 0.70];

$banners = [
    ['Black Week Mega Deals', 'Up to -60% on the biggest RPGs of the year. Demo prices, real fun.', 'Shop the deal', 'cyberpunk-2077-steam-global'],
    ['Become the Tarnished', 'Elden Ring keys from verified sellers, delivered instantly.', 'Get Elden Ring', 'elden-ring-steam-global'],
    ['Gather your party', 'Compare Baldur\'s Gate 3 offers from verified sellers and pick your price.', 'Compare offers', 'baldurs-gate-3-steam-global'],
];

$featured = [
    ['baldurs-gate-3-steam-global', 'Game of the Year winner'],
    ['hades-steam-global', 'Indie masterpiece'],
    ['ghost-of-tsushima-directors-cut-steam-global', 'New on PC'],
    ['hollow-knight-steam-global', 'Under €10 with top sellers'],
    ['stardew-valley-steam-global', 'Cozy favourite'],
    ['lies-of-p-steam-global', 'Hidden gem'],
];

return compact('products', 'sellers', 'priceMultipliers', 'banners', 'featured', 'steam');
