Feature: Merge two spots
  Rules:
    - The spot that stays gets what the other one had; the other one is gone.
    - The two are different spots.

  Scenario: Two spots are one place
    Given the explore service merges spots
    When the agent merges "spot-2" into "spot-1"
    Then the merged spot is given with where to see it
    And the explore service was told to keep "spot-1" and to merge "spot-2" into it

  Scenario Outline: Two spots that are not valid are not merged
    When the agent merges <merge> into <keep>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | merge    | keep     | reason              |
      | "spot-1" | "spot-1" | two different spots |
      | ""       | "spot-1" | merge must be       |
      | "spot-2" | ""       | keep must be        |
      | nothing  | "spot-1" | merge is required   |
      | "spot-2" | nothing  | keep is required    |

  Scenario: One of them is not there
    Given the explore service refuses to "merge the spots" with "NOT_FOUND"
    When the agent merges "spot-9" into "spot-1"
    Then it is refused as "not_found", saying "list_spots"

  Scenario: It is not known whether they were merged
    Given the explore service does not confirm to "merge the spots"
    When the agent merges "spot-2" into "spot-1"
    Then it is refused as "uncertain", saying "list_spots"
    And the explore service was asked once
