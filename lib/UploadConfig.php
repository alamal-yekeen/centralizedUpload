<?php
declare(strict_types=1);
require_once __DIR__ . '/Db.php';

final class UploadConfig
{
    /** Allowed MSSQL bind targets by dataType token. */
    public const DATA_TYPES = [
        'int'             => 'SQLINT4',
        'bigint'          => 'SQLBIGINT',
        'decimal'         => 'SQLDECIMAL',   // decimal(p,s)
        'money'           => 'SQLFLT8',
        'float'           => 'SQLFLT8',
        'varchar'         => 'SQLVARCHAR',   // varchar(n)
        'nvarchar'        => 'SQLWVARCHAR',  // nvarchar(n)
        'text'            => 'SQLVARCHAR',
        'ntext'           => 'SQLWVARCHAR',
        'date'            => 'SQLDATE',
        'datetime'        => 'SQLTYPE_TIMESTAMP',
        'datetime2'       => 'SQLTYPE_TIMESTAMP',
        'bit'             => 'SQLBIT',
        'uniqueidentifier'=> 'SQLVARCHAR',
    ];

    /** Rules that must carry a value. */
    public const RULE_HAS_ARG = ['minlen','maxlen','in','regex','unique','exists'];

    /**
     * Load an active config by id.
     * @return array{id:int,title:string,name:string,config:array}
     */
    public static function load(int $id): array
    {
        $rows = Db::query(
            "SELECT id, title, name, config, status FROM UploadConfig WHERE id = ? AND status = 1",
            [$id]
        );
        if (!$rows) {
            throw new RuntimeException("Upload config #$id not found or inactive.");
        }
        $r = $rows[0];
        $schema = self::parseAndValidate((string)$r['config']);
        return [
            'id'     => (int)$r['id'],
            'title'  => (string)$r['title'],
            'name'   => (string)$r['name'],
            'config' => $schema,
        ];
    }

    /** All active configs for the dropdown. */
    public static function listActive(): array
    {
        return Db::query(
            "SELECT id, title, name FROM UploadConfig WHERE status = 1 ORDER BY title"
        );
    }

    /** Parse JSON and validate against the upload schema. Returns normalized array. */
    public static function parseAndValidate(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new InvalidArgumentException('Config is not valid JSON: ' . json_last_error_msg());
        }
        return self::validateSchema($data);
    }

    /** Validate the decoded config structure and normalize it. */
    public static function validateSchema(array $cfg): array
    {
        if (empty($cfg['table']) || !is_string($cfg['table'])) {
            throw new InvalidArgumentException('config.table is required (string).');
        }
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $cfg['table'])) {
            throw new InvalidArgumentException('config.table contains invalid characters.');
        }
        if (empty($cfg['columns']) || !is_array($cfg['columns'])) {
            throw new InvalidArgumentException('config.columns is required (non-empty array).');
        }

        $seen = [];
        $cols = [];
        foreach ($cfg['columns'] as $i => $c) {
            $where = "columns[$i]";
            foreach (['column','caption','dataType'] as $req) {
                if (empty($c[$req]) || !is_string($c[$req])) {
                    throw new InvalidArgumentException("$where.$req is required (string).");
                }
            }
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $c['column'])) {
                throw new InvalidArgumentException("$where.column contains invalid characters.");
            }
            if (isset($seen[$c['column']])) {
                throw new InvalidArgumentException("$where.column '{$c['column']}' is duplicated.");
            }
            $seen[$c['column']] = true;

            $dt = self::parseDataType((string)$c['dataType'], $where);       // ['base'=>..., 'type'=>'int'|...]
            $rules = self::parseRules($c['validations'] ?? '', $where);     // ['required','minlen:2',...]
            $nullable = !empty($c['nullable']);

            $cols[] = [
                'column'      => $c['column'],
                'caption'     => $c['caption'],
                'dataType'    => $dt['raw'],          // original token e.g. varchar(255)
                'baseType'    => $dt['base'],         // e.g. varchar
                'bindType'    => self::DATA_TYPES[$dt['base']],
                'validations' => $rules,
                'nullable'    => $nullable,
            ];
        }

        return ['table' => $cfg['table'], 'columns' => $cols];
    }

    /** @return array{raw:string,base:string} */
    private static function parseDataType(string $dt, string $where): array
    {
        $dt = trim($dt);
        if (!preg_match('/^([A-Za-z]+)(?:\(\s*(\d+)(?:\s*,\s*(\d+))?\s*\))?$/', $dt, $m)) {
            throw new InvalidArgumentException("$where.dataType '$dt' is malformed.");
        }
        $base = strtolower($m[1]);
        if (!isset(self::DATA_TYPES[$base])) {
            throw new InvalidArgumentException("$where.dataType base '$base' is not supported. Allowed: " . implode(', ', array_keys(self::DATA_TYPES)));
        }
        return ['raw' => $dt, 'base' => $base];
    }

    /** Accepts pipe string ("required|minlen:2") or array. Returns list of rule tokens. */
    private static function parseRules($raw, string $where): array
    {
        if ($raw === '' || $raw === null) {
            return [];
        }
        $list = is_array($raw) ? $raw : explode('|', (string)$raw);
        $out = [];
        foreach ($list as $token) {
            $token = trim((string)$token);
            if ($token === '') continue;
            $name = strtolower(strtok($token, ':'));
            if (in_array($name, self::RULE_HAS_ARG, true) && !str_contains($token, ':')) {
                throw new InvalidArgumentException("$where validation '$token' requires an argument.");
            }
            $out[] = $token;
        }
        return $out;
    }

    /** Build an insert statement + typed bind list for a config. */
    public static function buildInsertSql(array $cfg): string
    {
        $cols = array_column($cfg['columns'], 'column');
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $quoted = implode(', ', array_map(fn($c) => "[$c]", $cols));
        return "INSERT INTO [{$cfg['table']}] ($quoted) VALUES ($placeholders)";
    }
}