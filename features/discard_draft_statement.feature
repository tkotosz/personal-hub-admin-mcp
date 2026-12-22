Feature: Discard draft statement
  Rules:
    - Only a draft is thrown away; its bills are free again.

  Scenario: The draft is thrown away
    Given the bills service removes drafts
    When the owner discards the draft "statement-1"
    Then the removed draft is named
    And the receipt says "This draft was removed"

  Scenario: It is gone already
    Given the bills service refuses to "remove the draft" with "NOT_FOUND"
    When the owner discards the draft "statement-1"
    Then it is refused as "not_found", saying "Find its current ID"

  Scenario: It was sent already
    Given the bills service refuses to "remove the draft" with "NOT_DRAFT"
    When the owner discards the draft "statement-1"
    Then it is refused as "conflict", saying "tell the owner its status"

  Scenario: No draft named
    When the owner discards the draft " "
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

  Scenario: It is not known whether the draft was removed
    Given the bills service does not confirm to "remove the draft"
    When the owner discards the draft "statement-1"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
