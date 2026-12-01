CREATE DATABASE IF NOT EXISTS tide_timber
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE tide_timber;

CREATE TABLE IF NOT EXISTS users (
  user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  contact_number VARCHAR(30) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('guest', 'admin') NOT NULL DEFAULT 'guest',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
  room_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_name VARCHAR(120) NOT NULL,
  room_type VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  facilities VARCHAR(255) NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  price_per_night DECIMAL(10,2) UNSIGNED NOT NULL,
  max_guests TINYINT UNSIGNED NOT NULL,
  room_status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (room_id),
  KEY idx_rooms_status_price (room_status, price_per_night)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  booking_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  guest_name VARCHAR(120) NOT NULL,
  guest_email VARCHAR(190) NOT NULL,
  guest_contact VARCHAR(30) NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  guests TINYINT UNSIGNED NOT NULL DEFAULT 1,
  total_amount DECIMAL(10,2) UNSIGNED NOT NULL,
  booking_status ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
  booking_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (booking_id),
  KEY idx_bookings_availability (room_id, booking_status, check_in, check_out),
  KEY idx_bookings_guest (user_id, booking_date),
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id)
    REFERENCES rooms (room_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_booking_dates CHECK (check_out > check_in),
  CONSTRAINT chk_booking_guests CHECK (guests > 0)
) ENGINE=InnoDB;

-- Demo accounts use "password" as their password. Replace these credentials before deployment.
INSERT INTO users (name, email, contact_number, password, role) VALUES
  ('Villa Administrator', 'admin@tideandtimber.lk', '+94 77 000 0001', '$2y$12$JLS2BZlziGTezIFmDPOYSukj7FEiv/uslKN/bexBbvjle/B0o2jou', 'admin'),
  ('Avery Perera', 'guest@example.com', '+94 77 000 0002', '$2y$12$JLS2BZlziGTezIFmDPOYSukj7FEiv/uslKN/bexBbvjle/B0o2jou', 'guest')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO rooms (room_name, room_type, description, facilities, image_url, price_per_night, max_guests, room_status) VALUES
  ('The Palm Room', 'Garden room', 'A sunlit room opening onto our leafy courtyard, with a private terrace for unhurried mornings.', 'King bed · Garden terrace · Rain shower', 'assets/images/rooms/palm-room.jpg', 18500, 2, 'active'),
  ('The Tide Suite', 'Ocean view suite', 'A breezy upstairs suite with soft sea views, generous space and your own little balcony.', 'King bed · Ocean-facing balcony · Rain shower', 'assets/images/rooms/tide-suite.jpg', 27500, 3, 'active'),
  ('The Timber House', 'Family villa', 'A tucked-away two-bedroom stay for friends or family, with room to gather and a garden all to yourselves.', 'Two bedrooms · Private garden · Living room', 'assets/images/rooms/timber-house.jpg', 39000, 5, 'active'),
  ('The Dune Bungalow', 'Beach bungalow', 'A calm, light-filled bungalow with a shaded veranda and easy access to the shore.', 'Queen bed · Private veranda · Rain shower', 'assets/images/rooms/dune-bungalow.jpg', 22000, 2, 'active'),
  ('The Seabreeze Loft', 'Ocean view loft', 'An airy loft with a private balcony, made for lingering over breakfast and watching the waves.', 'King bed · Ocean-facing balcony · Lounge area', 'assets/images/rooms/seabreeze-loft.jpg', 32000, 3, 'active'),
  ('The Coral Garden Villa', 'Garden villa', 'A spacious three-bedroom villa where family and friends can gather around a private garden.', 'Three bedrooms · Private garden · Living room', 'assets/images/rooms/coral-garden-villa.jpg', 46000, 6, 'active')
ON DUPLICATE KEY UPDATE room_name = VALUES(room_name);
