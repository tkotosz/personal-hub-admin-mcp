Feature: Change an idea
  Rules:
    - What is not mentioned stays as it is; a note given as nothing is taken away.
    - A place the owner was at is kept, marked as such.
    - One the owner really dreams of gets a star.
    - A position is changed as a whole.

  Scenario Outline: One thing changes
    Given the explore service changes spots
    When the owner changes "spot-1": <change>
    Then the changed spot is given with where to see it
    And the explore service was given for "spot-1" only <change>

    Examples:
      | change                        |
      | they were there               |
      | they were not there after all |
      | they really dream of it       |
      | it is no dream any more       |
      | another name and kind         |
      | another position              |
      | a new note                    |
      | no note any more              |
      | two links taken away          |

  Scenario Outline: A change that is not valid is not sent
    When the owner changes "spot-1": <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem                   | reason                                     |
      | nothing                   | at least one field                         |
      | only a latitude           | latitude and longitude together            |
      | only a longitude          | latitude and longitude together            |
      | a latitude of 91          | latitude must be                           |
      | a longitude of -181       | longitude must be                          |
      | a name of 201 characters  | name must be 1 to 200                      |
      | a kind nobody knows       | kind must be one of                        |
      | a note of 2001 characters | note must be 1 to 2000                     |
      | a word for been           | been must be                               |
      | a word for the star       | isStarred must be                          |
      | no links to take away     | removeReferences must be a list of 1 to 20 |
      | 21 links to take away     | removeReferences must be a list of 1 to 20 |

  Scenario: No spot is named
    When the owner changes "": they were there
    Then it is refused as "invalid_input", saying "id must be"

  Scenario: The spot is not there
    Given the explore service refuses to "change the spot" with "NOT_FOUND"
    When the owner changes "spot-9": they were there
    Then it is refused as "not_found", saying "list_spots"

  Scenario: It is not known whether the change was saved
    Given the explore service does not confirm to "change the spot"
    When the owner changes "spot-1": they were there
    Then it is refused as "uncertain", saying "list_spots"
    And the explore service was asked once
