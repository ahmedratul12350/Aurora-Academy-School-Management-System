INSERT IGNORE INTO branding (id,logo_url,motto,admission_copy) VALUES
(1,'assets/school-logo.jpg','জ্ঞান, শৃঙ্খলা ও মানবিক মূল্যবোধে সম্ভাবনাময় আগামী গড়ার প্রত্যয়।','প্লে থেকে দশম শ্রেণি · আবাসিক ও অনাবাসিক শিক্ষার তথ্য');
INSERT IGNORE INTO slides (id,label,title,body,image_url,alt_text,destination,button_text,sort_order) VALUES
(1,NULL,'শিক্ষার আলোয় আগামীর পথচলা।','ভর্তি, পাঠ পরিকল্পনা ও বিদ্যালয়ের সর্বশেষ খবর একসাথে খুঁজে নিন।','assets/learning/classroom.webp','জানালার আলোয় খোলা বই ও কলম','admission','ভর্তির তথ্য',1),
(2,'Science & discovery','প্রশ্ন থেকে শুরু নতুন আবিষ্কার।','বিজ্ঞান ও কম্পিউটার ল্যাব সম্পর্কে জানুন এবং একাডেমিক তথ্য দেখুন।','assets/learning/science.webp','অণুবীক্ষণ যন্ত্র ও কাচের বিকার','labs','ল্যাবের তথ্য',2),
(3,'Books & reading','বইয়ের পাতায় নতুন জগৎ।','পাঠাগারের তথ্য ও শিক্ষার্থীদের জন্য প্রকাশিত পাঠ পরিকল্পনা দেখুন।','assets/learning/library.webp','আলোয় ভরা বইয়ের তাক','library','পাঠাগারের তথ্য',3);
