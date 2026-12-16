<?php

namespace Core;

class Model
{
    protected static $table = '';

    public static function find($id)
    {
        $stm = Db::load()->prepare("SELECT * FROM `" . static::$table . "` WHERE id = :id");
        $stm->execute(['id' => $id]);
        return $stm->fetch();
    }

    public static function all($where = '', $params = [], $order = '')
    {
        $sql = "SELECT * FROM `" . static::$table . "`";
        if ($where) $sql .= " WHERE " . $where;
        if ($order) $sql .= " ORDER BY " . $order;
        $stm = Db::load()->prepare($sql);
        $stm->execute($params);
        return $stm->fetchAll();
    }

    public static function findBy($where, $params = [])
    {
        $stm = Db::load()->prepare("SELECT * FROM `" . static::$table . "` WHERE " . $where . " LIMIT 1");
        $stm->execute($params);
        $row = $stm->fetch();
        return $row ?: null;
    }

    public static function insert(array $data)
    {
        $keys = array_keys($data);
        $cols = implode(', ', array_map(fn($k) => "`$k`", $keys));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", $keys));
        $stm = Db::load()->prepare("INSERT INTO `" . static::$table . "` ($cols) VALUES ($placeholders)");
        $stm->execute($data);
        return Db::load()->lastInsertId();
    }

    public static function update($id, array $data)
    {
        $sets = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($data)));
        $data['_id'] = $id;
        $stm = Db::load()->prepare("UPDATE `" . static::$table . "` SET $sets WHERE id = :_id");
        $stm->execute($data);
    }

    public static function delete($id)
    {
        $stm = Db::load()->prepare("DELETE FROM `" . static::$table . "` WHERE id = :id");
        $stm->execute(['id' => $id]);
    }

    public static function count($where = '', $params = [])
    {
        $sql = "SELECT COUNT(*) as cnt FROM `" . static::$table . "`";
        if ($where) $sql .= " WHERE " . $where;
        $stm = Db::load()->prepare($sql);
        $stm->execute($params);
        return (int) $stm->fetch()['cnt'];
    }

    /** Свободна заявка, когато CRUD-ът не стига. */
    public static function query(string $sql, array $params = []): array
    {
        $stm = Db::load()->prepare($sql);
        $stm->execute($params);
        return $stm->fetchAll();
    }
}
