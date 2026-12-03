<?php
declare(strict_types=1);

namespace Mconnect\AdminActionLog\Model;

/**
 * Which model events are recorded and how.
 *
 * Keys are model event prefixes ($_eventPrefix of the core model):
 * - type: entity_type written to the log
 * - group: switch under mconnect_admin_action_log/entities/
 * - label: data keys used for the readable label, first non-empty wins
 * - empty: write a row for an update even when no simple field changed
 * - only: diff only these fields (otherwise all loaded fields)
 * - ignore: fields never diffed
 * - parent: log under the parent entity id taken from this field
 */
class EntityMap
{
    private const COMMON_IGNORE = [
        'updated_at', 'created_at', 'update_time', 'creation_time', 'modified', 'form_key', 'row_id',
        'created_in', 'updated_in',
    ];

    private const MAP = [
        'catalog_product' => [
            'type' => 'product', 'group' => 'product', 'label' => ['sku', 'name'], 'empty' => true,
            'ignore' => ['has_options', 'required_options', 'category_ids', 'media_gallery', 'tier_price',
                'quantity_and_stock_status', 'url_path'],
        ],
        'catalog_category' => [
            'type' => 'category', 'group' => 'category', 'label' => ['name'], 'empty' => true,
            'ignore' => ['children_count', 'url_path', 'all_children', 'path_ids'],
        ],
        'customer' => [
            'type' => 'customer', 'group' => 'customer', 'label' => ['email'], 'empty' => true,
            'ignore' => ['failures_num', 'first_failure', 'lock_expires', 'rp_token', 'rp_token_created_at',
                'password_hash', 'session_cutoff', 'confirmation'],
        ],
        'sales_order' => [
            'type' => 'order', 'group' => 'order', 'label' => ['increment_id'], 'empty' => false,
            'only' => ['state', 'status', 'customer_email', 'customer_firstname', 'customer_lastname',
                'customer_group_id'],
        ],
        'sales_order_address' => [
            'type' => 'order', 'group' => 'order', 'label' => [], 'empty' => false, 'parent' => 'parent_id',
            'no_create' => true, 'no_delete' => true,
            'ignore' => ['entity_id', 'parent_id', 'quote_address_id', 'customer_address_id', 'customer_id',
                'vat_is_valid', 'vat_request_id', 'vat_request_date', 'vat_request_success'],
        ],
        'sales_order_status_history' => [
            'type' => 'order', 'group' => 'order', 'label' => [], 'empty' => false, 'parent' => 'parent_id',
            'comment' => true,
        ],
        'cms_page' => [
            'type' => 'cms_page', 'group' => 'cms', 'label' => ['title', 'identifier'], 'empty' => true,
            'ignore' => ['stores'],
        ],
        'cms_block' => [
            'type' => 'cms_block', 'group' => 'cms', 'label' => ['title', 'identifier'], 'empty' => true,
            'ignore' => ['stores'],
        ],
        'salesrule_rule' => [
            'type' => 'cart_rule', 'group' => 'rules', 'label' => ['name'], 'empty' => true,
            'ignore' => ['times_used'],
        ],
        'catalogrule_rule' => [
            'type' => 'catalog_rule', 'group' => 'rules', 'label' => ['name'], 'empty' => true,
            'ignore' => [],
        ],
        'admin_user' => [
            'type' => 'admin_user', 'group' => 'admin_users', 'label' => ['username'], 'empty' => false,
            'ignore' => ['logdate', 'lognum', 'reload_acl_flag', 'failures_num', 'first_failure', 'lock_expires',
                'extra', 'created', 'rp_token_created_at'],
        ],
        'authorization_roles' => [
            'type' => 'admin_role', 'group' => 'admin_users', 'label' => ['role_name'], 'empty' => true,
            'role_groups_only' => true,
            'ignore' => ['tree_level', 'sort_order', 'parent_id'],
        ],
    ];

    /**
     * Entity types shown in the admin filter, value => label.
     */
    public const TYPE_LABELS = [
        'product' => 'Product',
        'category' => 'Category',
        'customer' => 'Customer',
        'order' => 'Order',
        'cms_page' => 'CMS Page',
        'cms_block' => 'CMS Block',
        'cart_rule' => 'Cart Price Rule',
        'catalog_rule' => 'Catalog Price Rule',
        'config' => 'Configuration',
        'admin_user' => 'Admin User',
        'admin_role' => 'Admin Role',
    ];

    public const ACTION_LABELS = [
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
        'comment' => 'Comment',
        'mass' => 'Mass action',
        'reset' => 'Reset to default',
    ];

    /**
     * Event name like "catalog_product_save_after" to its spec, or null when not tracked.
     */
    public function getByEventName(string $eventName): ?array
    {
        foreach (['_save_before', '_save_after', '_delete_after'] as $suffix) {
            $len = strlen($suffix);
            if (strlen($eventName) > $len && substr($eventName, -$len) === $suffix) {
                $prefix = substr($eventName, 0, -$len);
                if (isset(self::MAP[$prefix])) {
                    $spec = self::MAP[$prefix];
                    $spec['ignore'] = array_merge(self::COMMON_IGNORE, $spec['ignore'] ?? []);
                    return $spec;
                }
                return null;
            }
        }
        return null;
    }
}
