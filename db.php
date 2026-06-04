<?php
declare(strict_types=1);

use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Command;
use MongoDB\Driver\Exception\Exception as MongoDriverException;
use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;

function mongo_uri(): string
{
    return getenv('MONGODB_URI') ?: 'mongodb://127.0.0.1:27017';
}

function mongo_db_name(): string
{
    return getenv('MONGODB_DB') ?: 'turf_booking';
}

function mongo_manager(): Manager
{
    static $manager = null;

    if ($manager instanceof Manager) {
        return $manager;
    }

    try {
        $manager = new Manager(mongo_uri());
        $manager->executeCommand('admin', new Command(['ping' => 1]));
    } catch (MongoDriverException $exception) {
        die('MongoDB connection failed. Start MongoDB and check MONGODB_URI in db.php or environment variables. Error: ' . $exception->getMessage());
    }

    return $manager;
}

function mongo_namespace(string $collection): string
{
    return mongo_db_name() . '.' . $collection;
}

function mongo_type_map(): array
{
    return [
        'root' => 'array',
        'document' => 'array',
        'array' => 'array',
    ];
}

function mongo_find(string $collection, array $filter = [], array $options = []): array
{
    $query = new Query($filter, $options);
    $cursor = mongo_manager()->executeQuery(mongo_namespace($collection), $query);
    $cursor->setTypeMap(mongo_type_map());
    return $cursor->toArray();
}

function mongo_find_one(string $collection, array $filter = [], array $options = []): ?array
{
    $options['limit'] = 1;
    $rows = mongo_find($collection, $filter, $options);
    return $rows[0] ?? null;
}

function mongo_next_sequence(string $name): int
{
    $bulk = new BulkWrite();
    $bulk->update(
        ['_id' => $name],
        ['$inc' => ['seq' => 1]],
        ['upsert' => true]
    );

    mongo_manager()->executeBulkWrite(mongo_namespace('counters'), $bulk);
    $counter = mongo_find_one('counters', ['_id' => $name]);
    return (int) ($counter['seq'] ?? 1);
}

function mongo_insert(string $collection, array $document, ?string $sequenceField = null): array
{
    if ($sequenceField !== null && !isset($document[$sequenceField])) {
        $document[$sequenceField] = mongo_next_sequence($collection . '.' . $sequenceField);
    }

    if (!isset($document['created_at'])) {
        $document['created_at'] = date('c');
    }

    $bulk = new BulkWrite();
    $id = $bulk->insert($document);
    mongo_manager()->executeBulkWrite(mongo_namespace($collection), $bulk);
    $document['_id'] = $id;
    return $document;
}

function mongo_update(string $collection, array $filter, array $set, array $options = []): void
{
    $bulk = new BulkWrite();
    $bulk->update($filter, ['$set' => $set], $options + ['multi' => true, 'upsert' => false]);
    mongo_manager()->executeBulkWrite(mongo_namespace($collection), $bulk);
}

function mongo_delete(string $collection, array $filter, array $options = []): void
{
    $bulk = new BulkWrite();
    $bulk->delete($filter, $options + ['limit' => 0]);
    mongo_manager()->executeBulkWrite(mongo_namespace($collection), $bulk);
}

function mongo_count(string $collection, array $filter = []): int
{
    $command = new Command([
        'count' => $collection,
        'query' => $filter,
    ]);

    $result = mongo_manager()->executeCommand(mongo_db_name(), $command)->toArray();
    return (int) (($result[0]->n ?? 0));
}

function mongo_sort_by_field(array &$rows, string $field, int $direction = 1): void
{
    usort($rows, static function (array $a, array $b) use ($field, $direction): int {
        $left = $a[$field] ?? null;
        $right = $b[$field] ?? null;

        if ($left === $right) {
            return 0;
        }

        $result = $left <=> $right;
        return $direction >= 0 ? $result : -$result;
    });
}

function format_money(float $amount): string
{
    return number_format($amount, 2);
}
?>
