Feature: Add filter rule
  Rules:
    - A rule says whether a service's records of a kind are kept or forgotten, for a sender and a subject.
    - Adding it settles the held proposals it decides, and says how many.
    - A rule needs its reason, which is shown with every decision it makes.

  Scenario: Forget a sender's mail
    Given Brain accepts the rule and settles 4 held proposals
    When I add a rule forgetting the mail of the sender "news@example.com" because "newsletter"
    Then I see the rule saved with its action and that 4 held proposals were settled
    And Brain was given the rule as written

  Scenario Outline: A rule that is not valid is not sent
    When I add a rule with "<problem>"
    Then the rule is refused as "invalid_input"
    And Brain received no rule

    Examples:
      | problem                |
      | no reason              |
      | a reason that is long  |
      | a kind nobody knows    |
      | no decision            |
      | a service with capitals |
      | an empty sender        |
      | an empty subject       |

  Scenario: Brain does not say how many it settled
    Given Brain saves a rule but does not say how many it settled
    When I add a rule forgetting the mail of the sender "news@example.com" because "newsletter"
    Then the rule is refused as "uncertain"

  Scenario: Brain refuses the rule
    Given Brain refuses the rule as invalid
    When I add a rule forgetting the mail of the sender "news@example.com" because "newsletter"
    Then the rule is refused as "invalid_input"

  Scenario: Brain could not confirm the rule
    Given Brain could not confirm the rule
    When I add a rule forgetting the mail of the sender "news@example.com" because "newsletter"
    Then the rule is refused as "uncertain"
