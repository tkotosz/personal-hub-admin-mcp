Feature: List the trails
  Rules:
    - All trails are given in short, each with how far it is done; trips are not among them.
    - One asked for by its ID is given whole: its stages by their own numbers, and what is planned on it.
    - Lines and heights are never asked for.

  Scenario: The trails of the owner
    Given the owner has two trails and a trip
    When the owner asks for their trails
    Then the trails are listed with how far they are done and where to see them
    And the trails were asked for in short

  Scenario: No trail yet
    Given the owner has only a trip
    When the owner asks for their trails
    Then no trail is listed

  Scenario: One trail whole
    Given the owner has the trail "trail/1"
    When the owner opens the trail "trail/1"
    Then the trail is shown with its stages and what is planned on it
    And the trail "trail/1" was asked for whole

  Scenario: There is no such trail
    Given there is no such trail
    When the owner opens the trail "trail-9"
    Then it is refused as "not_found", saying "with list_trails"

  Scenario: No trail is named
    When the owner opens the trail ""
    Then it is refused as "invalid_input", saying "trailId must be"
    And the trips service is asked nothing

  Scenario: The trips service gives no list
    Given the trips service gives no list of adventures
    When the owner asks for their trails
    Then it is refused as "unavailable", saying "The trips service gave no usable answer"

  Scenario Outline: The trips service is down
    Given the trips service is down
    When the owner <asks>
    Then it is refused as "unavailable", saying "Hub could not complete this read"

    Examples:
      | asks                      |
      | asks for their trails     |
      | opens the trail "trail/1" |
