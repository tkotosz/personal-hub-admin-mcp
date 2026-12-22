Feature: Share statement
  Rules:
    - The link is public: the receipt says so, and that it was sent to nobody.

  Scenario: The link for the tenant
    Given the bills service makes links
    When the owner shares "statement-1"
    Then the statement is shown with its link and when it expires
    And the receipt says "Anyone with it can download"

  Scenario: No document to send
    Given the bills service refuses to "make the link" with "NOTHING_TO_SHARE"
    When the owner shares "statement-1"
    Then it is refused as "conflict", saying "no link is needed"

  Scenario: The statement comes back without a link
    Given the bills service makes no link
    When the owner shares "statement-1"
    Then it is refused as "uncertain"

  Scenario: No statement named
    When the owner shares " "
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

  Scenario: It is not known whether the link was made
    Given the bills service does not confirm to "make the link"
    When the owner shares "statement-1"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
