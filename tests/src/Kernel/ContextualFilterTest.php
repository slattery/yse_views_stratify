<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_views_stratify\Kernel;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests that the stratify query uses the contextual filters of the display.
 *
 * The stratify query takes one row, so that its result depends on them.
 */
#[Group('yse_views_stratify')]
#[RunTestsInSeparateProcesses]
class ContextualFilterTest extends StratifyKernelTestBase {

  protected const ONE_ROW = [
    'pager' => ['type' => 'some', 'options' => ['items_per_page' => 1, 'offset' => 0]],
  ];

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['taxonomy'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('taxonomy_term');
    $this->installConfig(['taxonomy']);
    Vocabulary::create(['vid' => 'tags', 'name' => 'Tags'])->save();
  }

  /**
   * Tests a filter on a field of the content itself.
   */
  public function testContentType(): void {
    $this->createNodes(2, ['promote' => 1]);
    $pages = $this->createNodes(3, ['promote' => 1, 'type' => 'page']);
    $this->createView(['arguments' => ['type' => $this->handler('type', 'node_type')]], self::ONE_ROW);
    $this->assertSplit([$pages[0]], [$pages[1], $pages[2]], ['page']);
    $this->assertSplit([1], [2], ['article']);
  }

  /**
   * Tests a stratify query that has contextual filters of its own.
   */
  public function testOwnContextualFilter(): void {
    $this->createNodes(1, ['promote' => 1]);
    $pages = $this->createNodes(2, ['promote' => 1, 'type' => 'page']);
    $arguments = ['type' => $this->handler('type', 'node_type')];
    $this->createView(['arguments' => $arguments], self::ONE_ROW + ['arguments' => $arguments]);
    $this->assertSplit([$pages[0]], [$pages[1]], ['page']);
  }

  /**
   * Tests a stratify query that overrides and removes the contextual filters.
   */
  public function testOverriddenWithoutContextualFilter(): void {
    $this->createNodes(1, ['promote' => 1]);
    $pages = $this->createNodes(2, ['promote' => 1, 'type' => 'page']);
    $this->createView(['arguments' => ['type' => $this->handler('type', 'node_type')]], self::ONE_ROW + ['arguments' => []]);
    $this->assertSplit([$pages[0]], [$pages[1]], ['page']);
  }

  /**
   * Tests contextual filters that only the two displays have.
   *
   * @param array $argument
   *   The contextual filter.
   * @param string $value
   *   Its value.
   * @param array $relationships
   *   The relationships of the two displays.
   */
  protected function assertInherited(array $argument, string $value, array $relationships = []): void {
    // The first node has other values than the next two.
    $view = $this->createView([], self::ONE_ROW);
    $displays = $view->get('display');
    foreach ([self::EXCLUSIVE, self::REMAINDER] as $id) {
      $displays[$id]['display_options'] = [
        'arguments' => ['filter' => $argument + ['id' => 'filter']],
        'relationships' => $relationships,
        'defaults' => ['arguments' => FALSE, 'relationships' => FALSE],
      ];
    }
    $view->set('display', $displays)->save();
    $this->assertSplit([2], [3], [$value]);
  }

  /**
   * Tests a simple contextual filter.
   */
  public function testInheritedSimple(): void {
    $this->createNodes(1, ['promote' => 1]);
    $this->createNodes(2, ['promote' => 1, 'type' => 'page']);
    $this->assertInherited($this->handler('type', 'node_type'), 'page');
  }

  /**
   * Tests a filter for several values.
   */
  public function testInheritedMultipleValues(): void {
    $this->createUser([], 'first', FALSE, ['uid' => 5]);
    $this->createUser([], 'second', FALSE, ['uid' => 6]);
    $this->createNodes(1, ['promote' => 1]);
    $this->createNodes(1, ['promote' => 1, 'uid' => 5]);
    $this->createNodes(1, ['promote' => 1, 'uid' => 6]);
    $this->assertInherited($this->handler('uid', 'numeric', ['break_phrase' => TRUE]), '5+6');
  }

  /**
   * Tests a filter on a part of a date, for which there is no column.
   */
  public function testInheritedDate(): void {
    $this->createNodes(1, ['promote' => 1, 'created' => strtotime('2020-06-01')]);
    $this->createNodes(2, ['promote' => 1, 'created' => strtotime('2024-06-01')]);
    $this->assertInherited($this->handler('created_year', 'date_year'), '2024');
  }

  /**
   * Tests a filter on a term and the terms below it.
   */
  public function testInheritedTermDepth(): void {
    Term::create(['tid' => 1, 'vid' => 'tags', 'name' => 'Parent'])->save();
    Term::create(['tid' => 2, 'vid' => 'tags', 'name' => 'Child', 'parent' => [1]])->save();
    $this->createTagsField();
    $this->createNodes(1, ['promote' => 1]);
    $this->createNodes(2, ['promote' => 1, 'field_tags' => [2]]);
    $this->assertInherited($this->handler('term_node_tid_depth', 'taxonomy_index_tid_depth', ['depth' => 1]), '1');
  }

  /**
   * Tests a filter that uses a relationship.
   */
  public function testInheritedRelationship(): void {
    $this->createUser([], 'editor', FALSE, ['uid' => 5]);
    $this->createNodes(1, ['promote' => 1]);
    $this->createNodes(2, ['promote' => 1, 'uid' => 5]);
    $this->assertInherited(
      $this->handler('name', 'string', ['relationship' => 'uid'], 'users_field_data'),
      'editor',
      ['uid' => $this->handler('uid', 'standard', ['required' => TRUE])],
    );
  }

  /**
   * Tests the exception value, which turns a contextual filter off.
   */
  public function testInheritedException(): void {
    $this->createNodes(1, ['type' => 'page']);
    $this->createNodes(2, ['promote' => 1]);
    $view = $this->createView([], self::ONE_ROW);
    $displays = $view->get('display');
    foreach ([self::EXCLUSIVE, self::REMAINDER] as $id) {
      $displays[$id]['display_options'] = [
        'arguments' => [
          'type' => $this->handler('type', 'node_type', ['exception' => ['value' => 'all']]),
        ],
        'defaults' => ['arguments' => FALSE],
      ];
    }
    $view->set('display', $displays)->save();
    $this->assertSplit([2], [1, 3], ['all']);
  }

  /**
   * Tests a contextual filter that gets its value from the view's settings.
   */
  public function testDefaultValue(): void {
    $this->createNodes(1, ['promote' => 1]);
    $this->createNodes(2, ['promote' => 1, 'type' => 'page']);
    $view = $this->createView([], self::ONE_ROW);
    $displays = $view->get('display');
    foreach ([self::EXCLUSIVE, self::REMAINDER] as $id) {
      $displays[$id]['display_options'] = [
        'arguments' => [
          'type' => $this->handler('type', 'node_type', [
            'default_action' => 'default',
            'default_argument_type' => 'fixed',
            'default_argument_options' => ['argument' => 'page'],
          ]),
        ],
        'defaults' => ['arguments' => FALSE],
      ];
    }
    $view->set('display', $displays)->save();
    $this->assertSplit([2], [3]);
  }

  /**
   * Tests displays that use the same value for different contextual filters.
   */
  public function testSameValueForDifferentFilters(): void {
    $this->createUser([], 'first', FALSE, ['uid' => 5]);
    $this->createNodes(1, ['promote' => 1, 'uid' => 5]);
    $this->createNodes(4, ['promote' => 1]);
    $view = $this->createView([], self::ONE_ROW);
    $displays = $view->get('display');
    foreach ([self::EXCLUSIVE => 'nid', self::REMAINDER => 'uid'] as $id => $field) {
      $displays[$id]['display_options'] = [
        'arguments' => [$field => $this->handler($field, 'numeric')],
        'defaults' => ['arguments' => FALSE],
      ];
    }
    $view->set('display', $displays)->save();
    // Node 5 is the first one with ID 5, node 1 the first one by user 5.
    $this->assertSplit([5], [], ['5']);
  }

  /**
   * Tests a view in another view, without a value for its contextual filter.
   *
   * The stratify query then uses the route parameters of the page, but the
   * displays themselves don't.
   */
  public function testNestedViewUsesRouteParameters(): void {
    $this->createNodes(1, ['promote' => 1]);
    $this->createNodes(2, ['promote' => 1, 'type' => 'page']);
    $this->createView(['arguments' => ['type' => $this->handler('type', 'node_type')]]);
    $request = Request::create('/list/page');
    $request->setSession($this->container->get('request_stack')->getSession());
    $request->attributes->set('_raw_variables', new InputBag(['type' => 'page']));
    $this->container->get('request_stack')->push($request);

    $this->assertSplit([1, 2, 3], []);
    foreach ([self::EXCLUSIVE => [2, 3], self::REMAINDER => [1]] as $display => $expected) {
      $view = Views::getView('articles');
      $view->setDisplay($display);
      $view->parent_views = ['other:default'];
      $view->execute();
      $this->assertSame($expected, array_map(fn($row) => (int) $row->_entity->id(), $view->result));
    }
  }

  /**
   * Creates the field "field_tags".
   */
  protected function createTagsField(): void {
    FieldStorageConfig::create([
      'field_name' => 'field_tags',
      'entity_type' => 'node',
      'type' => 'entity_reference',
      'cardinality' => FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED,
      'settings' => ['target_type' => 'taxonomy_term'],
    ])->save();
    FieldConfig::create([
      'field_name' => 'field_tags',
      'entity_type' => 'node',
      'bundle' => 'article',
    ])->save();
  }

}
