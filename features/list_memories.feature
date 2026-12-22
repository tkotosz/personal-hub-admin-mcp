Feature: List memories
  Rules:
    - The owner's memories of one kind are listed without searching, a page at a time.
    - They can be narrowed to a time.

  Scenario: List a kind
    Given Brain has one topic, the bicycle, and more on the next page
    When I list the topics
    Then I see the bicycle and where the next page starts
    And Brain was asked for the first 20 topics

  Scenario: The next page of a time
    Given Brain has one topic, the bicycle, and more on the next page
    When I list the next 5 topics of December
    Then Brain was asked for exactly that page

  Scenario Outline: A list that is not valid is not sent
    When I list memories with "<problem>"
    Then the list is refused as "invalid_input"
    And Brain was asked for no list

    Examples:
      | problem             |
      | no kind             |
      | an unknown kind     |
      | a time that is none |
      | none at once        |
      | an empty page mark  |

  Scenario Outline: Brain gives no usable answer
    Given Brain answers the list with "<answer>"
    When I list the topics
    Then the list is refused as "unavailable"

    Examples:
      | answer       |
      | a failure    |
      | half a reply |
