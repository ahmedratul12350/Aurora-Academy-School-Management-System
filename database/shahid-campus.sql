UPDATE settings SET name_en='Shahid High School & College'
WHERE id=1 AND name_en='Shahid Model School & College';

INSERT IGNORE INTO pages (slug,title,subtitle,body,status) VALUES
('wing-primary','প্রাথমিক বিভাগ','Primary','প্রাথমিক শাখার ভর্তি ও শিক্ষাবিষয়ক তথ্য দেখুন।','published'),
('wing-junior','নিম্ন মাধ্যমিক বিভাগ','Junior Secondary','ষষ্ঠ থেকে অষ্টম শ্রেণির পাঠ্যক্রম ও সাপ্তাহিক পাঠ পরিকল্পনা দেখুন।','published'),
('wing-secondary','মাধ্যমিক বিভাগ','Secondary · SSC','মাধ্যমিক শাখার পাঠ্যক্রম, পরীক্ষার রুটিন ও ভর্তি সংক্রান্ত তথ্য দেখুন।','published'),
('wing-higher','উচ্চ মাধ্যমিক বিভাগ','Higher Secondary · HSC','বিজ্ঞান, ব্যবসায় শিক্ষা ও মানবিক শাখা। বর্তমান ভর্তি কার্যক্রম সম্পর্কে জানতে স্কুল অফিসে যোগাযোগ করুন।','published');
