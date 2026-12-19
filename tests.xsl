<?xml version="1.0" encoding="ISO-8859-1"?>
<xsl:transform version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
  <xsl:output
    method="xml"
    indent="yes"
  />
    
  <xsl:template match="/">
    <project name="openads" default="test">
      <macrodef name="fulltest">
        <attribute name="test.name"/>
        <attribute name="php"/>
        <attribute name="db.type"/>
        <attribute name="db.host"/>
        <attribute name="db.port"/>
        <attribute name="db.username"/>
        <attribute name="db.password"/>
        <attribute name="db.name"/>
        <attribute name="db.table.type"/>
        <attribute name="audit.enabled"/>
        <sequential>
          <echo message="fulltest for @{{test.name}} using @{{php}}"/>
          <echo>before config</echo>
          <exec dir="tests" executable="@{{php}}" failonerror="false" resultproperty="test.@{{test.name}}.configure" errorproperty="test.@{{test.name}}.error">
            <arg value="configuretest.php" />
            <arg value="@{{db.type}}" />
            <arg value="@{{db.host}}" />
            <arg value="@{{db.port}}" />
            <arg value="@{{db.username}}" />
            <arg value="@{{db.password}}" />
            <arg value="@{{db.name}}" />
            <arg value="@{{db.table.type}}" />
            <arg value="@{{audit.enabled}}" />
            <arg value="false" /> <!-- loadBalancingEnabled - see OAP-19 -->
            <arg value="@{{db.name}}" /> <!-- loadBalancingName see OAP-19 -->
          </exec>
          <echo>after config</echo>
          <fail message="Can't create configuration file for test: @{{test.name}}! Reason: ${{test.@{test.name}.error}}">
            <condition>
              <not>
                <equals arg1="0" arg2="${{test.@{{test.name}}.configure}}"/>
              </not>
            </condition>
          </fail>
          <echo>before phpunit tests</echo>
          <exec executable="@{{php}}" failonerror="false" resultproperty="test.@{{test.name}}.pcov">
            <arg value="-r" />
            <arg value="exit(extension_loaded('pcov') &amp;&amp; ini_get('pcov.enabled') ? 0 : 1);" />
          </exec>
          <condition property="test.@{{test.name}}.coverage" value="--coverage-php=${{basedir}}/build/test-coverage/@{{test.name}}.phpunit.cov" else="--no-coverage">
            <equals arg1="0" arg2="${{test.@{{test.name}}.pcov}}"/>
          </condition>
          <!-- In parallel shards, one for each CPU: see tests/Tools/Parallel/Runner.php -->
          <exec executable="@{{php}}" failonerror="false" resultproperty="test.@{{test.name}}.phpunit">
            <arg value="tests/Tools/Parallel/run.php" />
            <arg value="--log-junit=${{basedir}}/build/test-reports/@{{test.name}}.phpunit.xml" />
            <arg value="${{test.@{{test.name}}.coverage}}" />
          </exec>
          <echo>after phpunit tests</echo>
          <echo>before simple tests</echo>
          <!-- Skip SimpleTest when PHPUnit failed: Ant 1.7 has no if/unless on tasks,
               but exec only runs when its os attribute matches the current OS -->
          <condition property="test.@{{test.name}}.simpletest.os" value="${{os.name}}" else="none">
            <equals arg1="0" arg2="${{test.@{{test.name}}.phpunit}}"/>
          </condition>
          <exec dir="tests" executable="@{{php}}" failonerror="false" os="${{test.@{{test.name}}.simpletest.os}}"
          		output="build/test-results/@{{test.name}}.simpletest.xml"
          		error="build/test-results/@{{test.name}}.simpletest.error.txt"
          		resultproperty="test.@{{test.name}}.result">
              <arg value="-q" />
              <arg value="cli_test_runner.php" />
              <arg value="@{{php}}"/>
              <arg value="@{{test.name}}"/>
          </exec>
          <echo>after simple tests</echo>
          <echo>before xslt</echo>
          <xslt style="tests/simpletest2junit.xslt" basedir="build/test-results" destdir="build/test-reports">
            <mapper type="glob" from="@{{test.name}}.simpletest.xml" to="@{{test.name}}.junit.xml" />
          </xslt>
          <echo>after xslt</echo>
          <condition property="test.failure" value="@{{test.name}}">
            <or>
              <not>
                <equals arg1="0" arg2="${{test.@{{test.name}}.phpunit}}"/>
              </not>
              <not>
                <equals arg1="0" arg2="${{test.@{{test.name}}.result}}"/>
              </not>
            </or>
          </condition>
        </sequential>
      </macrodef>

      <target name="test">
      
      	<xsl:for-each select="/tests/audit/settings">
      
      		<xsl:variable name="auditsettings" select="."/>
      		
	        <xsl:for-each select="/tests/php/version">
	          <xsl:call-template name="fulltest">
	            <xsl:with-param name="php" select="."/>
	            <xsl:with-param name="auditsettings" select="$auditsettings"/>
	          </xsl:call-template>
	        </xsl:for-each>
        
        </xsl:for-each>

        <!-- Fail the build if there was test failure -->
        <fail message="Test Suite Failure: ${{test.failure}}">
          <condition>
            <isset property="test.failure"/>
          </condition>
        </fail>
      </target>
    </project>    

  </xsl:template>

  <xsl:template name="fulltest">
    <xsl:param name="php" select="."/>
    <xsl:param name="auditsettings"/>
    <xsl:for-each select="/tests/database/version">
      <xsl:variable name="db.table.type.trimmed"><xsl:value-of select="normalize-space(@db.table.type)"/></xsl:variable>
      <xsl:variable name="db.name.suffix"><xsl:if test="$db.table.type.trimmed != ''">_<xsl:value-of select="$db.table.type.trimmed"/></xsl:if></xsl:variable>
      <xsl:element name="fulltest">
        <xsl:attribute name="test.name"><xsl:value-of select="$php/@name"/>-<xsl:value-of select="@name"/>-<xsl:value-of select="$db.table.type.trimmed"/></xsl:attribute>
        <xsl:attribute name="php"><xsl:value-of select="$php/@executable"/></xsl:attribute>
        <xsl:attribute name="db.type"><xsl:value-of select="@db.type"/></xsl:attribute>
        <xsl:attribute name="db.host"><xsl:value-of select="@db.host"/></xsl:attribute>
        <xsl:attribute name="db.port"><xsl:value-of select="@db.port"/></xsl:attribute>
        <xsl:attribute name="db.username"><xsl:value-of select="@db.username"/></xsl:attribute>
        <xsl:attribute name="db.password"><xsl:value-of select="@db.password"/></xsl:attribute>
        <xsl:attribute name="db.name">
        	<xsl:choose>
        		<xsl:when test="$auditsettings/@enabled &gt; 0">
        			<xsl:value-of select="@db.name"/>_<xsl:value-of select="$php/@name"/><xsl:value-of select="$db.name.suffix"/>_<xsl:text>audit</xsl:text>
        		</xsl:when>
        		<xsl:otherwise>
        			<xsl:value-of select="@db.name"/>_<xsl:value-of select="$php/@name"/><xsl:value-of select="$db.name.suffix"/>
        		</xsl:otherwise>
        	</xsl:choose>
        </xsl:attribute>
        <xsl:attribute name="db.table.type"><xsl:value-of select="@db.table.type"/></xsl:attribute>
        <xsl:attribute name="audit.enabled"><xsl:value-of select="$auditsettings/@enabled"/></xsl:attribute>
      </xsl:element>
    </xsl:for-each>
  </xsl:template>

</xsl:transform>
