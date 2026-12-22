Feature: Delete memory
  Rules:
    - A memory of either mind is deleted, with the action to bring it back by.
    - A rule or a skill is never deleted here: only the owner takes away what guides Claude.
    - When it can't be told whether a memory guides Claude, it is not deleted.

  Scenario: Delete an owner memory
    Given Brain deletes what it is asked to
    And another memory is the only one that guides Claude
    When I delete the bicycle
    Then I receive the deletion with its action
    And only the bicycle was deleted

  Scenario: An owner memory that guides Claude stays
    Given Brain deletes what it is asked to
    And the bicycle guides Claude
    When I delete the bicycle
    Then the deletion is refused as "conflict"
    And nothing was deleted

  Scenario: Delete a memory of Claude's own
    Given Brain deletes what it is asked to
    And another memory is the only one that guides Claude
    When I delete the memory of Claude's own
    Then the memory of Claude's own was deleted

  Scenario: A memory that guides Claude stays
    Given Brain deletes what it is asked to
    And the memory of Claude's own guides Claude
    When I delete the memory of Claude's own
    Then the deletion is refused as "conflict"
    And nothing was deleted

  Scenario Outline: It can't be told what guides Claude
    Given Brain deletes what it is asked to
    And Brain answers what guides Claude with "<answer>"
    When I delete the memory of Claude's own
    Then the deletion is refused as "unavailable"
    And nothing was deleted

    Examples:
      | answer         |
      | a failure      |
      | nothing usable |

  Scenario: It was deleted before
    Given Brain says the bicycle was deleted before
    And another memory is the only one that guides Claude
    When I delete the bicycle
    Then the deletion is refused as "not_found"

  Scenario: The memory is named wrongly
    When I delete a memory by its title
    Then the deletion is refused as "invalid_input"
    And nothing was deleted
