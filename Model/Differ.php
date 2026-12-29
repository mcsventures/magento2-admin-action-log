<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Model;

use Magento\Eav\Model\Entity\AbstractEntity;
use Magento\Framework\Model\AbstractModel;

/**
 * Builds a field level diff between the values an object had when loaded and the values it was saved with.
 * Only scalar values and flat lists of scalars are compared. Arrays of arrays and objects are skipped.
 */
class Differ
{
    public const HIDDEN = '[hidden]';
    public const MAX_VALUE_LENGTH = 1000;
    public const MAX_FIELDS = 100;

    private const SECRET_PATTERN = '/(password|passwd|passphrase|secret|token|hash|signature|private_key|privatekey'
        . '|api_key|apikey|access_key|encryption_key|cvv|cc_number)/i';

    /**
     * @param AbstractModel $object
     * @param array $old values before the save
     * @param array $spec entry from EntityMap
     * @param string $fieldPrefix prepended to field names in the result
     * @return array list of ['f' => field, 'o' => old, 'n' => new]
     */
    public function diff(AbstractModel $object, array $old, array $spec, string $fieldPrefix = ''): array
    {
        if (!$old) {
            return [];
        }
        $new = $object->getData();
        $ignore = array_flip($spec['ignore'] ?? []);
        $idField = (string)$object->getIdFieldName();
        if ($idField !== '') {
            $ignore[$idField] = true;
        }
        $eavCodes = $this->getEavCodes($object);

        if (!empty($spec['only'])) {
            $keys = $spec['only'];
        } elseif ($eavCodes !== null) {
            $keys = array_keys($eavCodes);
        } else {
            $keys = array_keys($old);
        }

        $changes = [];
        foreach ($keys as $key) {
            $key = (string)$key;
            if (isset($ignore[$key]) || !array_key_exists($key, $new)) {
                continue;
            }
            $newValue = $new[$key];
            $hasOld = array_key_exists($key, $old);
            if (!$hasOld && (is_array($newValue) || $eavCodes === null)) {
                continue;
            }
            // EAV false means "Use Default Value" at store view scope (catalog AttributeFilter), not a new value.
            if ($newValue === false && $eavCodes !== null) {
                continue;
            }
            $oldValue = $hasOld ? $old[$key] : null;
            $o = $this->normalize($oldValue);
            $n = $this->normalize($newValue);
            if ($o === null || $n === null || $this->same($o, $n)) {
                continue;
            }
            if ($o === '' && $n === '0' && $eavCodes !== null && $this->isChoice($eavCodes[$key] ?? null)) {
                // Empty yes/no or dropdown stored as 0 on the first admin save: same meaning, not an edit.
                continue;
            }
            if ($this->isSecretName($key)) {
                $changes[] = ['f' => $fieldPrefix . $key, 'o' => self::HIDDEN, 'n' => self::HIDDEN];
            } else {
                $changes[] = ['f' => $fieldPrefix . $key, 'o' => $this->cut($o), 'n' => $this->cut($n)];
            }
            if (count($changes) >= self::MAX_FIELDS) {
                break;
            }
        }
        return $changes;
    }

    public function isSecretName(string $name): bool
    {
        if ($name === 'url_key') {
            return false;
        }
        return (bool)preg_match(self::SECRET_PATTERN, $name);
    }

    public function cut(string $value): string
    {
        if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') > self::MAX_VALUE_LENGTH) {
            return mb_substr($value, 0, self::MAX_VALUE_LENGTH, 'UTF-8') . ' [cut]';
        }
        if (!function_exists('mb_strlen') && strlen($value) > self::MAX_VALUE_LENGTH) {
            return substr($value, 0, self::MAX_VALUE_LENGTH) . ' [cut]';
        }
        return $value;
    }

    /**
     * Returns a comparable string, or null when the value cannot be compared (objects, nested arrays).
     *
     * @param mixed $value
     */
    public function normalize($value): ?string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_scalar($value)) {
            return (string)$value;
        }
        if (is_array($value)) {
            if ($value !== array_values($value)) {
                return null;
            }
            $items = [];
            foreach ($value as $item) {
                if (!is_scalar($item) && $item !== null) {
                    return null;
                }
                $items[] = (string)$item;
            }
            sort($items, SORT_STRING);
            return implode(',', $items);
        }
        return null;
    }

    /**
     * True when two stored values mean the same thing (equal numbers, or the same comma separated list in any order).
     */
    public function same(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        if (is_numeric($a) && is_numeric($b)) {
            // Postcodes, phone numbers and long codes: "1234" and "01234" are equal numbers but different values.
            $code = '/^-?0\d|^\+|^\d{16}/';
            return !preg_match($code, $a) && !preg_match($code, $b) && abs((float)$a - (float)$b) < 0.000001;
        }
        // Dates saved as "2026-12-03" and read back as "2026-12-03 00:00:00".
        $date = '/^(\d{4}-\d{2}-\d{2})(?: 00:00:00)?$/';
        if (preg_match($date, $a, $x) && preg_match($date, $b, $y)) {
            return $x[1] === $y[1];
        }
        // Multiselect values arrive as arrays and are stored as "3,1,2"; compare them as sets.
        $idList = '/^[\w\-]+(,[\w\-]+)+$/';
        if (preg_match($idList, $a) && preg_match($idList, $b)) {
            $x = explode(',', $a);
            $y = explode(',', $b);
            sort($x, SORT_STRING);
            sort($y, SORT_STRING);
            return $x === $y;
        }
        return false;
    }

    /**
     * @param mixed $attribute
     */
    private function isChoice($attribute): bool
    {
        if (!is_object($attribute) || !method_exists($attribute, 'getFrontendInput')) {
            return false;
        }
        return in_array((string)$attribute->getFrontendInput(), ['boolean', 'select'], true);
    }

    /**
     * Attribute codes the EAV resource loaded for this save, or null for flat entities.
     */
    private function getEavCodes(AbstractModel $object): ?array
    {
        try {
            $resource = $object->getResource();
        } catch (\Throwable $e) {
            return null;
        }
        if (!$resource instanceof AbstractEntity) {
            return null;
        }
        $codes = $resource->getAttributesByCode();
        return is_array($codes) && $codes ? $codes : [];
    }
}
