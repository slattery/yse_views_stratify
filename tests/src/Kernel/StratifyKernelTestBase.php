<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_views_stratify\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\views\Entity\View;
use Drupal\views\Views;

/**
 * Base class for tests with a stratified view of content.
 *
 * The view "articles" lists content by ID. Its embed_stratify_query display
 * selects the content that is promoted to the front page.
 */
abstract class StratifyKernelTestBase extends KernelTestBase {

  use UserCreationTrait;

  protected const EXCLUSIVE = 'top_exclusive_rows';

  protected const REMAINDER = 'rest_remainder_rows';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'filter',
    'views',
    'yse_views_stratify',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'user', 'filter', 'node']);
    foreach (['article', 'page'] as $type) {
      NodeType::create(['type' => $type, 'name' => $type])->save();
    }
    $this->setUpCurrentUser(['uid' => 2], ['access content']);
  }

  /**
   * Creates published nodes, titled "Node <ID>".
   *
   * @param int $count
   *   The number of nodes.
   * @param array $values
   *   Values for all of them, such as ['promote' => 1].
   *
   * @return int[]
   *   The IDs.
   */
  protected function createNodes(int $count, array $values = []): array {
    $ids = [];
    for ($i = 0; $i < $count; $i++) {
      $node = Node::create($values + [
        'type' => 'article',
        'title' => 'Node',
        'promote' => 0,
        'uid' => 2,
      ]);
      $node->save();
      $ids[] = (int) $node->id();
    }
    return $ids;
  }

  /**
   * Creates the view.
   *
   * @param array $default
   *   Options for the default display, shared by all displays.
   * @param array $stratify
   *   Options that only the embed_stratify_query display has.
   * @param array $values
   *   Values that replace those of the view itself.
   */
  protected function createView(array $default = [], array $stratify = [], array $values = []): View {
    $display = fn(string $id, string $plugin, array $options) => [
      'id' => $id,
      'display_title' => $id,
      'display_plugin' => $plugin,
      'position' => 0,
      'display_options' => $options,
    ];
    $stratify += [
      'filters' => [
        'promote' => $this->handler('promote', 'boolean', ['value' => '1']),
      ],
    ];
    // Options of its own take the place of those of the default display.
    $stratify['defaults'] = array_fill_keys(array_keys($stratify), FALSE);
    if (isset($stratify['filters'])) {
      $stratify['defaults']['filter_groups'] = FALSE;
    }
    $view = View::create($values + [
      'id' => 'articles',
      'label' => 'Articles',
      'base_table' => 'node_field_data',
      'base_field' => 'nid',
      'display' => [
        'default' => $display('default', 'default', $default + [
          'access' => ['type' => 'none', 'options' => []],
          'cache' => ['type' => 'none', 'options' => []],
          'pager' => ['type' => 'none', 'options' => []],
          'style' => ['type' => 'default', 'options' => []],
          'row' => ['type' => 'fields', 'options' => []],
          'fields' => ['title' => $this->handler('title', 'field')],
          'sorts' => ['nid' => $this->handler('nid', 'standard')],
        ]),
        'embed_stratify_query' => $display('embed_stratify_query', 'embed', $stratify),
        self::EXCLUSIVE => $display(self::EXCLUSIVE, 'embed', []),
        self::REMAINDER => $display(self::REMAINDER, 'embed', []),
        'plain' => $display('plain', 'embed', []),
      ],
    ]);
    $view->save();
    return $view;
  }

  /**
   * Returns the configuration of a field, filter, sort or contextual filter.
   */
  protected function handler(string $field, string $plugin, array $options = [], string $table = 'node_field_data'): array {
    return $options + [
      'id' => $field,
      'table' => $table,
      'field' => $field,
      'relationship' => 'none',
      'plugin_id' => $plugin,
    ];
  }

  /**
   * Runs a display and returns the IDs of its rows.
   *
   * @return int[]
   *   The IDs, in order.
   */
  protected function ids(string $display, array $args = [], ?int $page = NULL): array {
    $view = Views::getView('articles');
    $view->setDisplay($display);
    $view->setArguments($args);
    if ($page !== NULL) {
      $view->setCurrentPage($page);
    }
    $view->execute();
    return array_map(fn($row) => (int) $row->_entity->id(), $view->result);
  }

  /**
   * Asserts which rows the two displays show.
   */
  protected function assertSplit(array $exclusive, array $remainder, array $args = []): void {
    $this->assertSame($exclusive, $this->ids(self::EXCLUSIVE, $args), 'Exclusive rows');
    $this->assertSame($remainder, $this->ids(self::REMAINDER, $args), 'Remainder rows');
  }

}
