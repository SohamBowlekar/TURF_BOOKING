use('turf_booking');

db.createCollection('users');
db.createCollection('turfs');
db.createCollection('time_slots');
db.createCollection('bookings');
db.createCollection('payments');
db.createCollection('blocked_dates');
db.createCollection('counters');

db.users.createIndex({ id: 1 }, { unique: true });
db.users.createIndex({ email: 1 }, { unique: true });
db.turfs.createIndex({ turf_id: 1 }, { unique: true });
db.turfs.createIndex({ manager_id: 1 });
db.time_slots.createIndex({ slot_id: 1 }, { unique: true });
db.time_slots.createIndex({ turf_id: 1, start_time: 1, end_time: 1 }, { unique: true });
db.bookings.createIndex({ booking_id: 1 }, { unique: true });
db.bookings.createIndex({ turf_id: 1, booking_date: 1, time_slot_id: 1 });
db.bookings.createIndex({ user_id: 1 });
db.payments.createIndex({ payment_id: 1 }, { unique: true });
db.payments.createIndex({ booking_id: 1 }, { unique: true });
db.blocked_dates.createIndex({ block_id: 1 }, { unique: true });
db.blocked_dates.createIndex({ turf_id: 1, blocked_date: 1 }, { unique: true });

[
  'users.id',
  'turfs.turf_id',
  'time_slots.slot_id',
  'bookings.booking_id',
  'payments.payment_id',
  'blocked_dates.block_id'
].forEach((key) => {
  db.counters.updateOne({ _id: key }, { $setOnInsert: { seq: 0 } }, { upsert: true });
});
