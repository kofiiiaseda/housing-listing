SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS ronnie_daisy_studios;
CREATE DATABASE ronnie_daisy_studios CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ronnie_daisy_studios;

CREATE TABLE roles (
  id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(30) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id TINYINT UNSIGNED NOT NULL DEFAULT 3,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(255) DEFAULT NULL,
  bio VARCHAR(500) DEFAULT NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  last_login DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  selector CHAR(24) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_remember_selector (selector),
  CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(90) NOT NULL,
  type ENUM('service','media','post') NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug_type (slug, type)
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL,
  summary VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  price_from DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  duration VARCHAR(60) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('published','draft') NOT NULL DEFAULT 'published',
  created_by INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_services_slug (slug),
  KEY idx_services_category (category_id),
  CONSTRAINT fk_services_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE,
  CONSTRAINT fk_services_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_services_price CHECK (price_from >= 0)
) ENGINE=InnoDB;

CREATE TABLE media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(500) DEFAULT NULL,
  file_path VARCHAR(255) NOT NULL,
  media_type ENUM('image','video','audio') NOT NULL DEFAULT 'image',
  mime_type VARCHAR(80) NOT NULL,
  file_size INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_media_category (category_id),
  CONSTRAINT fk_media_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE,
  CONSTRAINT fk_media_user FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE posts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED DEFAULT NULL,
  title VARCHAR(160) NOT NULL,
  slug VARCHAR(180) NOT NULL,
  excerpt VARCHAR(300) NOT NULL,
  body TEXT NOT NULL,
  cover_image VARCHAR(255) DEFAULT NULL,
  status ENUM('published','draft') NOT NULL DEFAULT 'published',
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_posts_slug (slug),
  KEY idx_posts_category (category_id),
  CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE,
  CONSTRAINT fk_posts_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  preferred_date DATE NOT NULL,
  notes VARCHAR(500) DEFAULT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_service (service_id),
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE,
  CONSTRAINT chk_bookings_amount CHECK (amount >= 0)
) ENGINE=InnoDB;

CREATE TABLE enquiries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  service_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','in_progress','resolved') NOT NULL DEFAULT 'new',
  admin_notes VARCHAR(500) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_enquiries_status (status),
  CONSTRAINT fk_enquiries_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_enquiries_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE testimonials (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  service_id INT UNSIGNED DEFAULT NULL,
  client_name VARCHAR(100) NOT NULL,
  client_title VARCHAR(100) DEFAULT NULL,
  content VARCHAR(600) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
  is_approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_testimonials_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_testimonials_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL,
  CONSTRAINT chk_testimonials_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE faqs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key VARCHAR(60) NOT NULL,
  setting_value TEXT NOT NULL,
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key),
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE activity_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(60) NOT NULL,
  details VARCHAR(255) DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_activity_user (user_id),
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
USE ronnie_daisy_studios;

SET NAMES utf8mb4;

INSERT INTO roles (id,name,description) VALUES (1,'admin','Full access to the dashboard, users and settings'),(2,'staff','Manages content, bookings and enquiries'),(3,'customer','Registered client of the studio');

INSERT INTO users (id,role_id,full_name,email,phone,password_hash,bio,created_at) VALUES
(1,1,'Ronnie Daisy Mensah','admin@ronniedaisy.studio','0244000001','$2y$12$56dfBWympdE4gkVRmktd..AMCjjTOsdK4tHYWiekSOPFEino11JOy','Founder and creative director of Ronnie Daisy Studios.','2026-01-05 09:00:00'),
(2,2,'Kwame Asante','staff@ronniedaisy.studio','0244000002','$2y$12$BtjdxtFxkUY2T9gOYJ20x.TY.KdqL/OPf2JfkLIvPIcFqMurHjDf6','Studio manager and lead photographer.','2026-01-06 09:00:00'),
(3,3,'Ama Owusu','ama@example.com','0244514002','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-08-22 10:51:00'),
(4,3,'Kofi Boateng','kofi.boateng@example.com','0242961168','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-06-13 10:44:00'),
(5,3,'Akosua Darko','akosua.darko@example.com','0251711097','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-06-25 10:13:00'),
(6,3,'Yaw Mensah','yaw.mensah@example.com','0246139317','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-10-08 10:15:00'),
(7,3,'Efua Ansah','efua.ansah@example.com','0253173248','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-09-20 10:25:00'),
(8,3,'Kojo Appiah','kojo.appiah@example.com','0257545140','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-06-24 10:13:00'),
(9,3,'Abena Frimpong','abena.frimpong@example.com','0243334083','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-10-23 10:50:00'),
(10,3,'Kwesi Nyarko','kwesi.nyarko@example.com','0258164867','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-11-08 10:46:00'),
(11,3,'Adwoa Sarpong','adwoa.sarpong@example.com','0252151998','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-10-28 10:24:00'),
(12,3,'Nana Agyeman','nana.agyeman@example.com','0257239643','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-06-12 10:28:00'),
(13,3,'Esi Quaye','esi.quaye@example.com','0244666950','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-09-16 10:17:00'),
(14,3,'Kwabena Ofori','kwabena.ofori@example.com','0249687472','$2y$12$R10QtTKb.zinko6X6T4Rvu4lqdise6kISqLkvwO8mh7OCC9qA2JMC',NULL,'2026-10-25 10:53:00');

INSERT INTO categories (id,name,slug,type,description) VALUES
(1,'Graphic Design','graphic-design','service','Logos, brand identity and print design'),
(2,'Fine Art','fine-art','service','Paintings, murals and commissioned artwork'),
(3,'Photography','photography','service','Product, portrait and event photography'),
(4,'Craft & Ceramics','craft-ceramics','service','Handmade ceramics and textile prints'),
(5,'Training','training','service','Workshops and classes for all ages'),
(6,'Paintings','paintings','media','Studio paintings'),
(7,'Murals','murals','media','Public and private murals'),
(8,'Ceramics','ceramics','media','Pottery and ceramic work'),
(9,'Photography','photography','media','Photo shoots and behind the scenes'),
(10,'Digital Art','digital-art','media','Illustration and brand work'),
(11,'Promotional','promotional','media','Banners, flyer, video and audio'),
(12,'Studio News','studio-news','post','Announcements from the studio'),
(13,'Events','events','post','Exhibitions and workshops'),
(14,'Tips & Tutorials','tips-tutorials','post','Advice for creatives and clients');

INSERT INTO services (id,category_id,title,slug,summary,description,price_from,duration,image,is_featured,created_by,created_at) VALUES
(1,1,'Brand Identity Design','brand-identity-design','A complete visual identity: logo, colours, type and brand guide.','We research your audience and competitors, then design a logo, colour palette, type system and a brand guide your team can follow. You receive print-ready and web-ready files in every format you need.',3500.00,'3 to 4 weeks','uploads/images/branding.jpg',1,1,'2026-02-11 09:00:00'),
(2,1,'Logo Design','logo-design','A distinctive logo in three concepts with two rounds of revisions.','Our designers sketch three different logo directions, refine your favourite, and deliver vector, PNG and favicon files. Every logo is checked in colour, black and white, and at small sizes.',1200.00,'1 to 2 weeks','uploads/images/digital-art.jpg',0,1,'2026-05-19 09:00:00'),
(3,2,'Fine Art Commissions','fine-art-commissions','Original paintings on canvas, made for your home or office.','Tell us the space, size and mood you want. Our painters create an original piece on canvas using acrylic or oil, with progress photos at every stage and free delivery within Accra.',2500.00,'2 to 5 weeks','uploads/images/painting.jpg',1,1,'2026-02-15 09:00:00'),
(4,2,'Mural Painting','mural-painting','Large indoor and outdoor murals for businesses, schools and homes.','We plan the design with you, prepare the wall, and paint with weather-resistant paints. Murals are a strong way to bring colour and a message to a shop, school or office.',6000.00,'1 to 3 weeks','uploads/images/mural.jpg',1,1,'2026-01-18 09:00:00'),
(5,3,'Product Photography','product-photography','Clean studio photos of your products for online stores and adverts.','We photograph your products on clean backgrounds or styled sets, then edit every image for colour and sharpness. Ideal for online shops, menus and social media adverts.',900.00,'2 to 4 days','uploads/images/photography.jpg',0,1,'2026-01-19 09:00:00'),
(6,3,'Studio Portraits','studio-portraits','Professional portraits for personal brands, families and teams.','A relaxed session in our Accra studio with professional lighting. You choose your favourite shots and receive retouched, high-resolution images within five working days.',600.00,'1 day','uploads/images/studio-interior.jpg',0,1,'2026-01-19 09:00:00'),
(7,4,'Handmade Ceramics','handmade-ceramics','Custom pottery, vases and tableware made on our wheel in Accra.','Each piece is thrown by hand on the wheel, glazed and fired in our kiln. Order a single vase or a full dinner set in colours that match your space.',450.00,'2 to 3 weeks','uploads/images/ceramics.jpg',0,1,'2026-02-17 09:00:00'),
(8,4,'Textile Print Design','textile-print-design','Screen-printed fabric patterns inspired by Ghanaian heritage.','We design original patterns inspired by Adinkra symbols and kente, then screen-print them on cotton for fashion labels, interiors and corporate gifts.',1500.00,'2 weeks','uploads/images/workshop.jpg',0,1,'2026-05-16 09:00:00'),
(9,5,'Art Workshops & Classes','art-workshops-classes','Weekend classes in painting, printing and digital art.','Small classes for beginners and improvers. All materials are included and every student leaves with finished work and a certificate of participation.',250.00,'4 weekends','uploads/images/workshop.jpg',1,1,'2026-03-17 09:00:00');

INSERT INTO media (category_id,title,description,file_path,media_type,mime_type,file_size,uploaded_by,created_at) VALUES
(6,'Adinkra Abstract in Progress','Acrylic on canvas, painted in the studio.','uploads/images/painting.jpg','image','image/jpeg',405632,2,'2026-08-19 12:00:00'),
(7,'Faces of Jamestown Mural','Community mural in Jamestown, Accra.','uploads/images/mural.jpg','image','image/jpeg',529999,1,'2026-07-17 12:00:00'),
(8,'Terracotta Vase on the Wheel','Hand-thrown terracotta vase.','uploads/images/ceramics.jpg','image','image/jpeg',321564,1,'2026-10-19 12:00:00'),
(9,'Product Shoot: Woven Baskets','Studio product photography for a craft brand.','uploads/images/photography.jpg','image','image/jpeg',241367,2,'2026-08-24 12:00:00'),
(10,'Digital Portrait Illustration','Digital painting made on a pen display.','uploads/images/digital-art.jpg','image','image/jpeg',265186,2,'2026-10-12 12:00:00'),
(10,'Brand Identity Flat-lay','Stationery from a recent identity project.','uploads/images/branding.jpg','image','image/jpeg',312845,1,'2026-10-23 12:00:00'),
(9,'Inside the Studio','Our team at work in the Accra studio.','uploads/images/studio-interior.jpg','image','image/jpeg',341984,1,'2026-08-14 12:00:00'),
(11,'Screen Printing Workshop','Students printing textile patterns.','uploads/images/workshop.jpg','image','image/jpeg',457761,2,'2026-09-11 12:00:00'),
(11,'Open Studio Banner','Promotional web banner.','uploads/media/banner-open-studio.png','image','image/png',913109,1,'2026-10-28 12:00:00'),
(11,'Workshops Banner','Promotional web banner for weekend classes.','uploads/media/banner-workshops.png','image','image/png',435888,2,'2026-08-21 12:00:00'),
(11,'Promotional Flyer','A4 flyer for the studio.','uploads/media/flyer.png','image','image/png',1648173,2,'2026-10-24 12:00:00'),
(11,'Animated Daisy Mark','Animated version of the studio logo.','uploads/media/daisy-animated.gif','image','image/gif',322882,1,'2026-06-18 12:00:00'),
(11,'Studio Promo Video','A 45-second promotional video.','uploads/media/promo-video.mp4','video','video/mp4',7424795,2,'2026-11-12 12:00:00'),
(11,'Radio Advert','A 36-second radio advert with voice-over and highlife-style music.','uploads/media/audio-ad.mp3','audio','audio/mpeg',865922,1,'2026-11-19 12:00:00');

INSERT INTO posts (category_id,author_id,title,slug,excerpt,body,cover_image,published_at,created_at) VALUES
(12,2,'Ronnie Daisy Studios Opens in East Legon','studio-opens-east-legon','Our new studio is open for commissions, classes and walk-in visits.','Our new studio is open for commissions, classes and walk-in visits.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/studio-interior.jpg','2026-06-02 08:00:00','2026-06-02 08:00:00'),
(13,2,'Weekend Screen Printing Classes Start in December','screen-printing-classes-december','Learn to design and print your own fabric patterns over four weekends.','Learn to design and print your own fabric patterns over four weekends.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/workshop.jpg','2026-11-10 08:00:00','2026-11-10 08:00:00'),
(14,2,'Five Things to Prepare Before a Brand Identity Project','prepare-brand-identity-project','A short checklist that saves time and money when you hire a designer.','A short checklist that saves time and money when you hire a designer.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/branding.jpg','2026-07-15 08:00:00','2026-07-15 08:00:00'),
(13,2,'Faces of Jamestown: Behind the Mural','faces-of-jamestown-mural','How our team planned and painted a three-portrait mural in eight days.','How our team planned and painted a three-portrait mural in eight days.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/mural.jpg','2026-08-21 08:00:00','2026-08-21 08:00:00'),
(14,1,'How to Photograph Handmade Products with a Phone','photograph-products-with-phone','Simple lighting and framing tips for small businesses.','Simple lighting and framing tips for small businesses.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/photography.jpg','2026-09-12 08:00:00','2026-09-12 08:00:00'),
(12,2,'Our Ceramics Collection Is Now Available','ceramics-collection-available','Hand-thrown vases and bowls are now available to order.','Hand-thrown vases and bowls are now available to order.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/ceramics.jpg','2026-10-03 08:00:00','2026-10-03 08:00:00'),
(14,2,'Choosing Colours That Feel Ghanaian','choosing-ghanaian-colours','Where our palette of green, gold and terracotta comes from.','Where our palette of green, gold and terracotta comes from.

At Ronnie Daisy Studios we believe good design starts with listening. Every project begins with a short conversation about your goals, your audience and the feeling you want people to have when they see your work.

Our team of painters, designers and photographers then shares early sketches so you can give feedback before anything is final. This keeps the process clear and avoids surprises.

If you would like to talk about a project, visit the Contact page or book a service from our Services page. We reply to every enquiry within one working day.','uploads/images/painting.jpg','2026-10-28 08:00:00','2026-10-28 08:00:00');

INSERT INTO bookings (user_id,service_id,preferred_date,notes,amount,status,created_at) VALUES
(5,7,'2026-07-11',NULL,450.00,'completed','2026-06-30 12:08:00'),
(14,3,'2026-09-30',NULL,2500.00,'confirmed','2026-09-10 09:10:00'),
(10,5,'2026-10-28',NULL,900.00,'confirmed','2026-10-19 14:55:00'),
(11,3,'2026-10-11',NULL,2500.00,'cancelled','2026-09-15 14:14:00'),
(5,1,'2026-08-11',NULL,3500.00,'pending','2026-07-16 11:00:00'),
(10,9,'2026-11-12',NULL,250.00,'confirmed','2026-10-29 08:09:00'),
(9,6,'2026-09-18',NULL,600.00,'completed','2026-09-03 10:44:00'),
(11,7,'2026-11-21',NULL,450.00,'completed','2026-11-15 15:57:00'),
(13,9,'2026-11-08',NULL,250.00,'confirmed','2026-10-22 14:06:00'),
(10,8,'2026-09-18',NULL,1500.00,'pending','2026-09-11 11:28:00'),
(5,1,'2026-09-04',NULL,3500.00,'completed','2026-08-27 08:36:00'),
(5,6,'2026-07-20',NULL,600.00,'cancelled','2026-06-26 08:04:00'),
(6,7,'2026-09-18',NULL,450.00,'pending','2026-09-05 13:38:00'),
(8,5,'2026-07-22',NULL,900.00,'pending','2026-07-02 15:30:00'),
(10,3,'2026-07-20',NULL,2500.00,'pending','2026-06-22 13:47:00'),
(7,5,'2026-12-06',NULL,900.00,'pending','2026-11-25 16:23:00'),
(5,9,'2026-11-16',NULL,250.00,'cancelled','2026-10-18 16:19:00'),
(13,9,'2026-07-07',NULL,250.00,'completed','2026-06-24 16:23:00'),
(5,4,'2026-08-26',NULL,6000.00,'completed','2026-07-28 16:21:00'),
(13,3,'2026-12-03',NULL,2500.00,'completed','2026-11-04 11:51:00'),
(6,9,'2026-09-23',NULL,250.00,'completed','2026-09-11 11:33:00'),
(10,4,'2026-07-08',NULL,6000.00,'cancelled','2026-06-08 12:30:00'),
(7,3,'2026-12-14',NULL,2500.00,'confirmed','2026-11-25 13:23:00'),
(4,3,'2026-07-08',NULL,2500.00,'confirmed','2026-06-27 13:13:00'),
(10,7,'2026-11-24',NULL,450.00,'completed','2026-11-04 18:22:00'),
(13,1,'2026-12-17',NULL,3500.00,'confirmed','2026-11-17 11:30:00'),
(5,5,'2026-12-10',NULL,900.00,'confirmed','2026-11-10 14:29:00'),
(9,9,'2026-07-02',NULL,250.00,'completed','2026-06-22 10:01:00'),
(5,7,'2026-10-07',NULL,450.00,'completed','2026-09-28 17:52:00'),
(12,5,'2026-12-08',NULL,900.00,'pending','2026-11-16 16:08:00'),
(3,1,'2026-12-12',NULL,3500.00,'pending','2026-11-14 10:27:00'),
(6,9,'2026-08-05',NULL,250.00,'pending','2026-07-25 12:32:00'),
(6,9,'2026-11-20',NULL,250.00,'confirmed','2026-10-29 14:53:00'),
(5,1,'2026-09-25',NULL,3500.00,'completed','2026-08-30 17:52:00'),
(11,5,'2026-10-16',NULL,900.00,'pending','2026-10-07 16:32:00'),
(3,9,'2026-10-15',NULL,250.00,'completed','2026-09-21 08:49:00'),
(5,2,'2026-08-04',NULL,1200.00,'completed','2026-07-07 09:35:00'),
(3,4,'2026-12-22',NULL,6000.00,'confirmed','2026-11-22 09:56:00'),
(11,1,'2026-08-09',NULL,3500.00,'confirmed','2026-08-03 09:32:00'),
(10,6,'2026-06-15',NULL,600.00,'completed','2026-06-08 15:20:00'),
(12,6,'2026-11-30',NULL,600.00,'completed','2026-11-03 12:28:00'),
(11,6,'2026-10-13',NULL,600.00,'completed','2026-10-01 16:56:00'),
(7,6,'2026-07-31',NULL,600.00,'completed','2026-07-22 14:07:00'),
(9,5,'2026-09-01',NULL,900.00,'pending','2026-08-20 14:04:00'),
(6,8,'2026-09-15',NULL,1500.00,'completed','2026-08-17 10:45:00'),
(13,8,'2026-09-11',NULL,1500.00,'pending','2026-09-02 15:14:00');

INSERT INTO enquiries (user_id,service_id,name,email,phone,subject,message,status,created_at) VALUES
(NULL,5,'Kwabena Ofori','kwabena.ofori@example.com','0243731249','Quote for a company logo','Hello, I would like more information about quote for a company logo. Please let me know the cost and how long it takes. Thank you.','resolved','2026-06-29 11:52:00'),
(NULL,5,'Grace Addo','grace.addo@example.com','0249650417','Mural for our school','Hello, I would like more information about mural for our school. Please let me know the cost and how long it takes. Thank you.','in_progress','2026-08-01 11:35:00'),
(NULL,4,'Kojo Appiah','kojo.appiah@example.com','0246343972','Price of a family portrait','Hello, I would like more information about price of a family portrait. Please let me know the cost and how long it takes. Thank you.','in_progress','2026-09-20 11:15:00'),
(NULL,4,'Kwabena Ofori','kwabena.ofori@example.com','0248695218','Classes for my teenage son','Hello, I would like more information about classes for my teenage son. Please let me know the cost and how long it takes. Thank you.','new','2026-09-06 11:38:00'),
(NULL,4,'Kwabena Ofori','kwabena.ofori@example.com','0249681099','Bulk ceramic order','Hello, I would like more information about bulk ceramic order. Please let me know the cost and how long it takes. Thank you.','resolved','2026-06-09 11:49:00'),
(NULL,NULL,'Efua Ansah','efua.ansah@example.com','0244834497','Product photos for Instagram shop','Hello, I would like more information about product photos for instagram shop. Please let me know the cost and how long it takes. Thank you.','new','2026-10-14 11:16:00'),
(NULL,NULL,'Kofi Boateng','kofi.boateng@example.com','0244045926','Painting for office reception','Hello, I would like more information about painting for office reception. Please let me know the cost and how long it takes. Thank you.','resolved','2026-08-11 11:27:00'),
(NULL,4,'Daniel Tetteh','daniel.tetteh@example.com','0247810674','Textile print for fashion label','Hello, I would like more information about textile print for fashion label. Please let me know the cost and how long it takes. Thank you.','resolved','2026-07-08 11:19:00'),
(NULL,4,'Adwoa Sarpong','adwoa.sarpong@example.com','0242500926','Brand refresh for restaurant','Hello, I would like more information about brand refresh for restaurant. Please let me know the cost and how long it takes. Thank you.','resolved','2026-10-14 11:27:00'),
(NULL,NULL,'Ama Owusu','ama.owusu@example.com','0245511786','Wedding photography availability','Hello, I would like more information about wedding photography availability. Please let me know the cost and how long it takes. Thank you.','resolved','2026-07-21 11:11:00'),
(NULL,NULL,'Esi Quaye','esi.quaye@example.com','0244731386','Student discount for workshops','Hello, I would like more information about student discount for workshops. Please let me know the cost and how long it takes. Thank you.','resolved','2026-06-27 11:14:00'),
(NULL,NULL,'Efua Ansah','efua.ansah@example.com','0246690022','Delivery outside Accra','Hello, I would like more information about delivery outside accra. Please let me know the cost and how long it takes. Thank you.','resolved','2026-07-06 11:45:00');

INSERT INTO testimonials (user_id,service_id,client_name,client_title,content,rating,is_approved,created_at) VALUES
(3,1,'Ama Owusu','Owner, Ama Bakes','Ronnie Daisy Studios gave my bakery a logo and colours that customers remember. The brand guide made printing so easy.',5,1,'2026-10-18 15:00:00'),
(4,4,'Kofi Boateng','Head Teacher, Bright Stars School','The mural transformed our school entrance. The team was professional, tidy and finished on time.',5,1,'2026-11-14 15:00:00'),
(5,9,'Akosua Darko','Parent','My daughter loved the weekend painting class. She came home proud of her work every Saturday.',5,1,'2026-07-26 15:00:00'),
(6,5,'Yaw Mensah','Founder, Kente Lane','Our product photos look world class now and online sales went up within a month.',4,1,'2026-08-13 15:00:00'),
(7,3,'Efua Ansah','Interior Designer','The commissioned painting is the centre of our reception area. Clients ask about it every week.',5,1,'2026-08-18 15:00:00'),
(8,7,'Kojo Appiah','Restaurant Owner','Beautiful handmade bowls for our restaurant. We will order again for our second branch.',4,0,'2026-07-15 15:00:00');

INSERT INTO faqs (question,answer,sort_order,is_active) VALUES
('Where is Ronnie Daisy Studios located?','Our studio is at 14 Lagos Avenue, East Legon, Accra. Visitors are welcome Monday to Saturday.',1,1),
('How do I book a service?','Create a free account, open any service and use the booking form. We confirm every booking within one working day.',2,1),
('How much does a logo cost?','Logo design starts from GH₵ 1,200. The final price depends on the number of concepts and files you need.',3,1),
('Do you work with clients outside Accra?','Yes. We work with clients across Ghana and abroad by email, phone and video calls, and we deliver artwork by courier.',4,1),
('How long does a mural take?','Most murals take one to three weeks depending on the wall size, design detail and weather.',5,1),
('What payment methods do you accept?','We accept mobile money, bank transfer and cash. A 50% deposit starts most projects.',6,1),
('Do your classes include materials?','Yes. All paints, fabrics, screens and tools are included in the class fee.',7,1),
('Can I cancel or change a booking?','Yes. Contact us at least 48 hours before the booked date to change or cancel without a fee.',8,1);

INSERT INTO settings (setting_key,setting_value,updated_by) VALUES
('site_name','Ronnie Daisy Studios',1),
('tagline','Art and design rooted in Ghana',1),
('email','hello@ronniedaisy.studio',1),
('phone','+233 24 400 0001',1),
('address','14 Lagos Avenue, East Legon, Accra, Ghana',1),
('opening_hours','Mon to Sat, 9:00 am to 6:00 pm',1),
('facebook','https://facebook.com/ronniedaisystudios',1),
('instagram','https://instagram.com/ronniedaisystudios',1),
('items_per_page','6',1),
('maintenance_notice','',1);

INSERT INTO activity_log (user_id,action,details,ip_address) VALUES (1,'seed','Database created with demo data','127.0.0.1');
