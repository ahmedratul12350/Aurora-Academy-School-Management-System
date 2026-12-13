-- Fictional school for the multi-school demonstration.
INSERT IGNORE INTO settings (id,name_bn,name_en,address,phone,school_code) VALUES
(1,'অরোরা একাডেমি','Aurora Academy','নদীপাড় শিক্ষা চত্বর, সিলেট (নমুনা ঠিকানা)','00000-000000','DEMO-AURORA');
INSERT IGNORE INTO classes (id,name) VALUES (1,'Six'),(2,'Seven'),(3,'Eight');
INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES
('about','অরোরা একাডেমি পরিচিতি','About Aurora Academy','অরোরা একাডেমি একটি কাল্পনিক বিদ্যালয়। শিক্ষার্থীরা এখানে দলগত প্রকল্প, বিজ্ঞানচর্চা ও বইপড়ার মাধ্যমে শেখে।','published'),
('library','অরোরা পাঠাগার','Aurora reading room','অরোরা পাঠাগারে প্রতি সপ্তাহে পাঠচক্রে শিক্ষার্থীরা নিজেদের পছন্দের বই নিয়ে আলোচনা করে।','published');
INSERT IGNORE INTO notices (id,kind,title,body,category,published_at,status) VALUES
(1,'notice','অরোরা পাঠচক্রের নিবন্ধন','অরোরা একাডেমির শিক্ষার্থীরা পাঠচক্রে অংশ নিতে স্কুল অফিসে নাম জমা দিতে পারবে।','পাঠাগার','2026-01-10','published'),
(2,'news','অরোরায় বিজ্ঞান প্রদর্শনী','শিক্ষার্থীদের হাতে তৈরি প্রকল্প নিয়ে অরোরা একাডেমির বিজ্ঞান প্রদর্শনী অনুষ্ঠিত হয়েছে।','বিজ্ঞান','2026-01-12','published');
INSERT IGNORE INTO teachers (id,name,designation,department,published) VALUES (1,'নীরা রহমান','শিক্ষক','বিজ্ঞান',1);
INSERT IGNORE INTO leaders (id,name,title,summary,body,sort_order,published) VALUES
(1,'তানিয়া হাসান','অধ্যক্ষ','অরোরায় শেখার শুরু একটি প্রশ্ন দিয়ে।','আমাদের পাঠাগার ও বিজ্ঞান কর্মশালায় প্রতিটি শিক্ষার্থীর নতুন কিছু আবিষ্কারের সুযোগ আছে।',1,1);
INSERT IGNORE INTO gallery (id,title,image_url,caption,published) VALUES
(1,'অরোরা পাঠচক্র','assets/learning/library.webp','পাঠচক্রের প্রতীকী ছবি',1),
(2,'বিজ্ঞান কর্মশালা','assets/learning/science.webp','বিজ্ঞান কর্মশালার প্রতীকী ছবি',1);
